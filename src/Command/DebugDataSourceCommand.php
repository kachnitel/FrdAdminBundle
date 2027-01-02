<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Command;

use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\Service\AdminFormTypeResolver;
use Kachnitel\DataSourceContracts\FilterMetadata;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Debug output requires conditional formatting; methods delegate to helpers.
 *
 * @internal
 */
#[AsCommand(
    name: 'debug:datasource',
    description: 'Debug registered data sources and their configuration'
)]
class DebugDataSourceCommand extends Command
{
    public function __construct(
        private readonly DataSourceRegistry $registry,
        private readonly ?string $requiredRole = null,
        private readonly ?AdminFormTypeResolver $formTypeResolver = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'identifier',
            'i',
            InputOption::VALUE_REQUIRED,
            'Show details for a specific data source by identifier'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $identifier = $input->getOption('identifier');

        if (is_string($identifier)) {
            return $this->showDataSourceDetails($io, $identifier);
        }

        return $this->listDataSources($io);
    }

    private function listDataSources(SymfonyStyle $io): int
    {
        $dataSources = $this->registry->all();

        if (count($dataSources) === 0) {
            $io->warning('No data sources registered.');

            return Command::SUCCESS;
        }

        $io->title('Registered Data Sources');
        $io->text(sprintf('Found %d data source(s)', count($dataSources)));
        $io->newLine();

        $rows = [];
        foreach ($dataSources as $dataSource) {
            $rows[] = [
                $dataSource->getIdentifier(),
                $dataSource->getLabel(),
                $this->getSourceType($dataSource),
                $dataSource::class,
            ];
        }

        $io->table(['Identifier', 'Label', 'Type', 'Class'], $rows);

        $identifiers = $this->registry->getIdentifiers();
        $selectedIdentifier = $io->choice('Select a data source to see details:', $identifiers);

        return is_string($selectedIdentifier)
            ? $this->showDataSourceDetails($io, $selectedIdentifier)
            : Command::FAILURE;
    }

    private function showDataSourceDetails(SymfonyStyle $io, string $identifier): int
    {
        $dataSource = $this->registry->get($identifier);

        if ($dataSource === null) {
            $io->error(sprintf('Data source "%s" not found.', $identifier));
            $io->note('Available identifiers: ' . implode(', ', $this->registry->getIdentifiers()));

            return Command::FAILURE;
        }

        $io->title(sprintf('Data Source: %s', $dataSource->getLabel()));

        $this->displayBasicInfo($io, $dataSource);
        $this->displaySupportedActions($io, $dataSource);
        $this->displayAdminConfiguration($io, $dataSource);
        $this->displayColumns($io, $dataSource);
        $this->displayFilters($io, $dataSource);

        return Command::SUCCESS;
    }

    private function displayBasicInfo(SymfonyStyle $io, DataSourceInterface $dataSource): void
    {
        $io->section('Basic Information');
        $io->definitionList(
            ['Identifier' => $dataSource->getIdentifier()],
            ['Label' => $dataSource->getLabel()],
            ['Icon' => $dataSource->getIcon() ?? '<none>'],
            ['Type' => $this->getSourceType($dataSource)],
            ['Class' => $dataSource::class],
            ['ID Field' => $dataSource->getIdField()],
        );

        $io->section('Pagination Defaults');
        $io->definitionList(
            ['Sort By' => $dataSource->getDefaultSortBy()],
            ['Sort Direction' => $dataSource->getDefaultSortDirection()],
            ['Items Per Page' => (string) $dataSource->getDefaultItemsPerPage()],
        );
    }

    private function displaySupportedActions(SymfonyStyle $io, DataSourceInterface $dataSource): void
    {
        $io->section('Supported Actions');
        $actions = ['index', 'show', 'new', 'edit', 'delete', 'batch_delete', 'column_visibility', 'archive'];
        $rows = [];

        foreach ($actions as $action) {
            if ($action === 'archive' && $dataSource instanceof DoctrineDataSource) {
                $supported = !$dataSource->getAdminAttribute()->isArchiveDisabled();
            } elseif ($action === 'archive') {
                $supported = false;
            } elseif ($action === 'batch_delete') {
                $supported = $dataSource instanceof BatchActionDataSourceInterface
                    && in_array('delete', array_column($dataSource->getBatchActions(), 'name'), true);
            } else {
                try {
                    $supported = $dataSource->supportsAction($action);
                } catch (\Throwable) {
                    $supported = false;
                }
            }

            $rows[] = [
                $action,
                $supported ? '✓' : '✗',
                $this->getActionPermission($dataSource, $action),
            ];
        }

        $io->table(['Action', 'Supported', 'Permission / Access'], $rows);
    }

    private function displayAdminConfiguration(SymfonyStyle $io, DataSourceInterface $dataSource): void
    {
        if (!$dataSource instanceof DoctrineDataSource) {
            $io->section('Admin Configuration');
            $io->text('<info>Not available for custom data sources</info>');

            return;
        }

        $io->section('Admin Configuration');
        $io->definitionList(...$this->adminConfigurationRows($dataSource));
    }

    /**
     * @return list<array<string, string>>
     */
    private function adminConfigurationRows(DoctrineDataSource $dataSource): array
    {
        $admin = $dataSource->getAdminAttribute();

        return [
            ['Entity Class' => $dataSource->getEntityClass()],
            ['Resolved Form Type' => $this->resolveFormType($dataSource)],
            ['Object Authorization' => $this->enabledLabel($admin->isEnableObjectAuth())],
            ['Filters' => $this->enabledLabel($admin->isEnableFilters())],
            ['Batch Actions' => $this->batchActionsLabel($admin)],
            ['Column Visibility' => $this->enabledLabel($admin->isEnableColumnVisibility())],
            ['Inline Editing' => $this->enabledLabel($admin->isEnableInlineEdit())],
            ['Archive Expression' => $admin->getArchiveExpression() ?? '<global/default>'],
            ['Archive Role' => $admin->getArchiveRole() ?? '<global/default or authenticated>'],
            ['Archive Disabled' => $this->yesNoLabel($admin->isArchiveDisabled())],
        ];
    }

    private function batchActionsLabel(Admin $admin): string
    {
        return match (true) {
            $admin->isEnableBatchActions() => 'built-in delete and configured actions',
            $admin->isBatchActionsDisabled() => 'hidden',
            default => 'configured actions only',
        };
    }

    private function yesNoLabel(bool $value): string
    {
        return $value ? 'yes' : 'no';
    }

    private function enabledLabel(bool $enabled): string
    {
        return $enabled ? 'enabled' : 'disabled';
    }

    private function resolveFormType(DoctrineDataSource $dataSource): string
    {
        if ($this->formTypeResolver !== null) {
            return $this->formTypeResolver->resolve($dataSource->getShortName());
        }

        return $dataSource->getAdminAttribute()->getFormType() ?? '<not resolved>';
    }

    private function getActionPermission(DataSourceInterface $dataSource, string $action): string
    {
        if (!$dataSource instanceof DoctrineDataSource) {
            return $action === 'column_visibility' ? 'User preference' : 'Not exposed by data source';
        }

        $admin = $dataSource->getAdminAttribute();
        $permissionAction = match ($action) {
            'batch_delete' => 'delete',
            'column_visibility' => null,
            default => $action,
        };

        if ($permissionAction === null) {
            return 'User preference (no voter check)';
        }

        if ($admin->isActionDisabled($permissionAction)) {
            return 'Disabled for everyone';
        }

        $permission = $admin->getPermissionForAction($permissionAction);
        if ($permission !== null) {
            return $permission;
        }

        if ($this->requiredRole === null) {
            return 'Authentication disabled';
        }

        return $this->requiredRole;
    }

    private function displayColumns(SymfonyStyle $io, DataSourceInterface $dataSource): void
    {
        $io->section('Columns');
        $columns = $dataSource->getColumns();

        if (count($columns) === 0) {
            $io->text('<info>No columns defined</info>');

            return;
        }

        $rows = [];
        foreach ($columns as $name => $metadata) {
            $rows[] = [$name, $metadata->label, $metadata->type, $metadata->sortable ? '✓' : '✗', $metadata->template ?? '-'];
        }

        $io->table(['Name', 'Label', 'Type', 'Sortable', 'Template'], $rows);
    }

    private function displayFilters(SymfonyStyle $io, DataSourceInterface $dataSource): void
    {
        $io->section('Filters');
        $filters = $dataSource->getFilters();

        if (count($filters) === 0) {
            $io->text('<info>No filters defined</info>');

            return;
        }

        $rows = [];
        foreach ($filters as $name => $metadata) {
            $rows[] = [$name, $metadata->label ?? $name, $metadata->type, $metadata->operator, $this->getEnumInfo($metadata)];
        }

        $io->table(['Name', 'Label', 'Type', 'Operator', 'Enum Options'], $rows);
    }

    private function getEnumInfo(FilterMetadata $metadata): string
    {
        if ($metadata->enumOptions === null) {
            return '-';
        }

        if ($metadata->enumOptions->values !== null) {
            return (string) count($metadata->enumOptions->values);
        }

        if ($metadata->enumOptions->enumClass !== null) {
            return $metadata->enumOptions->enumClass;
        }

        return '-';
    }

    private function getSourceType(DataSourceInterface $dataSource): string
    {
        return $dataSource instanceof DoctrineDataSource ? 'Doctrine' : 'Custom';
    }
}
