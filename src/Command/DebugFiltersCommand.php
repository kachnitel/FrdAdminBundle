<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Utils\EntityHelper;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\CouplingBetweenObjects;
use PHPMD\Rule\Design\ExcessiveClassComplexity;

/**
 * Debug commands require comprehensive output formatting and access to multiple domain objects.
 *
 * @internal
 */
#[SuppressWarnings(ExcessiveClassComplexity::class)]
#[SuppressWarnings(CouplingBetweenObjects::class)]
#[AsCommand(
    name: 'admin:debug:filters',
    description: 'Debug filter metadata for admin entities'
)]
class DebugFiltersCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FilterMetadataProvider $filterMetadataProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('entityClass', InputArgument::OPTIONAL, 'Entity class name (short or full)')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Show all Doctrine entities, not just #[Admin] ones')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $entityClass = $input->getArgument('entityClass');
        $showAll = (bool) $input->getOption('all');
        $verbose = $io->isVerbose();

        if (!$entityClass) {
            $this->listEntities($io, $showAll, $verbose);
        } elseif (is_string($entityClass)) {
            $this->showEntityFilters($io, $entityClass, $verbose);
        }

        return Command::SUCCESS;
    }

    private function listEntities(SymfonyStyle $io, bool $showAll, bool $verbose): void
    {
        $allMetadata = $this->entityManager->getMetadataFactory()->getAllMetadata();

        $entities = [];
        foreach ($allMetadata as $metadata) {
            $className = $metadata->getName();
            $isAdmin = AttributeHelper::hasAttribute($className, Admin::class);

            if ($showAll || $isAdmin) {
                $entities[] = [
                    'class' => $className,
                    'shortName' => ObjectHelper::getClassName($className),
                    'isAdmin' => $isAdmin,
                ];
            }
        }

        if (empty($entities)) {
            $io->warning('No entities found. Use --all to show all Doctrine entities.');
            return;
        }

        $io->title('Admin Entities');

        $tableData = [];
        foreach ($entities as $entity) {
            $tableData[] = [
                $entity['shortName'],
                $entity['class'],
                $entity['isAdmin'] ? '<info>Yes</info>' : 'No',
            ];
        }

        $io->table(['Short Name', 'Full Class', '#[Admin]'], $tableData);

        $shortNames = array_column($entities, 'shortName');
        $selectedClass = $io->choice('Select an entity to inspect:', $shortNames);
        if (is_string($selectedClass)) {
            $this->showEntityFilters($io, $selectedClass, $verbose);
        }
    }

    private function showEntityFilters(SymfonyStyle $io, string $entityClass, bool $verbose): void
    {
        $fullClass = $this->resolveEntityClass($entityClass);

        if ($fullClass === null) {
            $io->error(sprintf('Entity "%s" not found.', $entityClass));
            return;
        }

        $io->title(sprintf('Filter Metadata for %s', $fullClass));

        try {
            $filters = $this->filterMetadataProvider->getFilters($fullClass);
        } catch (\Exception $e) {
            $io->error(sprintf('Error getting filters: %s', $e->getMessage()));
            return;
        }

        if (empty($filters)) {
            $io->warning('No filters configured for this entity.');
            if ($verbose) {
                $io->text('Possible reasons:');
                $io->listing([
                    'Entity has no properties with #[ORM\\Column] or associations',
                    'All properties have #[ColumnFilter(enabled: false)]',
                    'Entity is not a valid Doctrine entity',
                ]);
            }
            return;
        }

        $metadata = $this->entityManager->getClassMetadata($fullClass);

        foreach ($filters as $column => $config) {
            $this->printFilterConfig($io, $column, $config, $metadata, $fullClass, $verbose);
        }

        // Show skipped properties in verbose mode
        if ($verbose) {
            $this->showSkippedProperties($io, $fullClass, $filters);
        }
    }

    /**
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @param class-string $entityClass
     */
    private function printFilterConfig(
        SymfonyStyle $io,
        string $column,
        array $config,
        ORM\ClassMetadata $metadata,
        string $entityClass,
        bool $verbose
    ): void {
        $type = is_string($config['type'] ?? null) ? $config['type'] : 'unknown';
        $enabled = ($config['enabled'] ?? true) === true;

        $io->section(sprintf('%s (%s)%s', $column, $type, $enabled ? '' : ' [DISABLED]'));

        if ($verbose) {
            $this->explainTypeDetection($io, $column, $config, $metadata, $entityClass);
        }

        $details = $this->getCommonFilterDetails($config);
        $details = array_merge($details, $this->getTypeSpecificDetails($io, $type, $config, $metadata, $column, $verbose));

        if (!empty($details)) {
            $io->table([], $details);
        }
    }

    /**
     * Get common filter details that apply to all filter types.
     *
     * @param array<string, mixed> $config
     * @return array<int, array{0: string, 1: string}>
     */
    private function getCommonFilterDetails(array $config): array
    {
        $details = [];

        if (isset($config['operator'])) {
            $details[] = ['Operator', $this->stringifyConfigValue($config['operator'])];
        }
        if (isset($config['label'])) {
            $details[] = ['Label', $this->stringifyConfigValue($config['label'])];
        }
        if (isset($config['placeholder'])) {
            $details[] = ['Placeholder', $this->stringifyConfigValue($config['placeholder'])];
        }
        if (isset($config['priority'])) {
            $details[] = ['Priority', $this->stringifyConfigValue($config['priority'])];
        }

        return $details;
    }

    /**
     * Get type-specific filter details.
     *
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<int, array{0: string, 1: string}>
     */
    private function getTypeSpecificDetails(
        SymfonyStyle $io,
        string $type,
        array $config,
        ORM\ClassMetadata $metadata,
        string $column,
        bool $verbose
    ): array {
        return match ($type) {
            'enum' => $this->getEnumDetails($config),
            'relation', 'collection' => $this->getRelationDetails($io, $config, $metadata, $column, $verbose),
            default => [],
        };
    }

    /**
     * Get enum-specific filter details.
     *
     * @param array<string, mixed> $config
     * @return array<int, array{0: string, 1: string}>
     */
    private function getEnumDetails(array $config): array
    {
        $details = [];

        if (isset($config['enumClass'])) {
            $details[] = ['Enum Class', $this->stringifyConfigValue($config['enumClass'])];
        }
        $details[] = ['Multiple', ($config['multiple'] ?? false) === true ? 'Yes' : 'No'];
        $details[] = ['Show All Option', ($config['showAllOption'] ?? true) === true ? 'Yes' : 'No'];

        return $details;
    }

    /**
     * Get relation-specific filter details.
     *
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<int, array{0: string, 1: string}>
     */
    private function getRelationDetails(
        SymfonyStyle $io,
        array $config,
        ORM\ClassMetadata $metadata,
        string $column,
        bool $verbose
    ): array {
        $details = [];

        if (isset($config['targetEntity'])) {
            $details[] = ['Target Entity', $this->stringifyConfigValue($config['targetEntity'])];
        }
        if (isset($config['targetClass'])) {
            $details[] = ['Target Class', $this->stringifyConfigValue($config['targetClass'])];
        }
        if (isset($config['searchFields'])) {
            $searchFields = $this->getStringList($config['searchFields']);
            $details[] = [
                '<options=bold>Search Fields</>',
                sprintf('<info>%s</info>', implode(', ', $searchFields)),
            ];

            if ($this->fellBackToId($searchFields, $metadata, $column)) {
                $details[] = [
                    '<comment>Hint</comment>',
                    '<comment>Auto-detection fell back to "id" (none of ' . implode('/', EntityHelper::LABEL_PROPERTIES) . ' on the target); '
                    . 'set #[ColumnFilter(searchFields: [...])] for useful matching</comment>',
                ];
            }

            if ($verbose) {
                $this->explainSearchFieldDetection($io, $config, $metadata, $column);
            }
        } else {
            $details[] = ['Search Fields', '<comment>Not configured (will fallback to id)</comment>'];
        }

        return $details;
    }

    /**
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @param class-string $entityClass
     */
    private function explainTypeDetection(
        SymfonyStyle $io,
        string $column,
        array $config,
        ORM\ClassMetadata $metadata,
        string $entityClass
    ): void {
        $type = is_string($config['type'] ?? null) ? $config['type'] : 'unknown';
        [$hasAttribute, $attributeType] = $this->getColumnFilterAttributeInfo($entityClass, $column);

        $reasons = $this->buildTypeDetectionReasons($hasAttribute, $attributeType, $metadata, $column, $type, $config);

        $io->text('Type detection:');
        foreach ($reasons as $reason) {
            $io->text('  ' . $reason);
        }
    }

    /**
     * Get ColumnFilter attribute info for a property.
     *
     * @param class-string $entityClass
     * @return array{0: bool, 1: string|null}
     */
    private function getColumnFilterAttributeInfo(string $entityClass, string $column): array
    {
        $reflection = new ReflectionClass($entityClass);

        $property = PropertyReflection::find($reflection, $column);
        if ($property === null) {
            return [false, null];
        }

        $attribute = AttributeHelper::getColumnFilterAttribute($entityClass, $column);
        if ($attribute === null) {
            return [false, null];
        }

        return [true, $attribute->type];
    }

    /**
     * Build reasons list for type detection explanation.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @param array<string, mixed> $config
     * @return list<string>
     */
    private function buildTypeDetectionReasons(
        bool $hasAttribute,
        ?string $attributeType,
        ORM\ClassMetadata $metadata,
        string $column,
        string $type,
        array $config
    ): array {
        $reasons = [];

        if ($hasAttribute && $attributeType !== null) {
            $reasons[] = sprintf('<info>✓</info> Type explicitly set via #[ColumnFilter(type: "%s")]', $attributeType);
        } elseif ($metadata->hasAssociation($column)) {
            $reasons[] = $this->getAssociationReason($metadata, $column);
        } elseif ($metadata->hasField($column)) {
            $reasons = array_merge($reasons, $this->getFieldReasons($metadata, $column, $type, $config));
        }

        $reasons[] = $hasAttribute
            ? '<info>✓</info> Has #[ColumnFilter] attribute'
            : '<comment>○</comment> No #[ColumnFilter] attribute (using auto-detection)';

        return $reasons;
    }

    /**
     * Get reason string for association type detection.
     *
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function getAssociationReason(ORM\ClassMetadata $metadata, string $column): string
    {
        $assocType = $metadata->getAssociationMapping($column)['type'] ?? 0;
        $assocTypeName = self::getAssociationTypeName($assocType);

        return sprintf('<info>✓</info> Detected as relation (Doctrine %s association)', $assocTypeName);
    }

    /**
     * True when the resolved search fields are just ["id"] and the property has no explicit
     * #[ColumnFilter(searchFields: ...)], i.e. auto-detection ran out of better candidates.
     *
     * @param list<string> $searchFields
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function fellBackToId(array $searchFields, ORM\ClassMetadata $metadata, string $column): bool
    {
        if ($searchFields !== ['id']) {
            return false;
        }

        $property = PropertyReflection::find(new ReflectionClass($metadata->getName()), $column);
        if ($property === null) {
            return true;
        }

        $attribute = AttributeHelper::getColumnFilterAttribute($metadata->getName(), $column);

        return $attribute === null || $attribute->searchFields === [];
    }

    private static function getAssociationTypeName(mixed $assocType): string
    {
        return match ($assocType) {
            ORM\ClassMetadata::ONE_TO_ONE => 'OneToOne',
            ORM\ClassMetadata::MANY_TO_ONE => 'ManyToOne',
            ORM\ClassMetadata::ONE_TO_MANY => 'OneToMany',
            ORM\ClassMetadata::MANY_TO_MANY => 'ManyToMany',
            default => 'Unknown',
        };
    }

    /**
     * Get reasons for field type detection.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @param array<string, mixed> $config
     * @return list<string>
     */
    private function getFieldReasons(ORM\ClassMetadata $metadata, string $column, string $type, array $config): array
    {
        $reasons = [];
        $doctrineType = $metadata->getTypeOfField($column);
        $reasons[] = sprintf('<info>✓</info> Doctrine field type "%s" → filter type "%s"', $doctrineType, $type);

        if ($type === 'enum' && isset($config['enumClass'])) {
            $reasons[] = sprintf(
                '<info>✓</info> Property type is PHP enum: %s',
                $this->stringifyConfigValue($config['enumClass'])
            );
        }

        return $reasons;
    }

    /**
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function explainSearchFieldDetection(
        SymfonyStyle $io,
        array $config,
        ORM\ClassMetadata $metadata,
        string $column
    ): void {
        if (!isset($config['targetClass'])) {
            return;
        }

        $targetClass = $config['targetClass'];
        if (!is_string($targetClass) || !class_exists($targetClass)) {
            return;
        }
        $targetMetadata = $this->entityManager->getClassMetadata($targetClass);
        $targetFields = $targetMetadata->getFieldNames();
        $searchFields = $this->getStringList($config['searchFields'] ?? []);

        $io->newLine();
        $io->text('<options=bold>Search field detection:</options>');

        // Check if explicitly configured
        if ($this->showExplicitSearchFields($io, $metadata, $column)) {
            return;
        }

        // Show auto-detection process
        $io->text(sprintf(
            '  <comment>○</comment> No explicit searchFields, checking target entity "%s"',
            ObjectHelper::getClassName($targetClass)
        ));
        $io->text(sprintf('  <comment>○</comment> Available fields: %s', implode(', ', $targetFields)));

        if ($this->showPrioritySearchField($io, $targetFields)) {
            return;
        }

        // Fallback to id
        if ($searchFields === ['id']) {
            $io->text(
                '  <comment>!</comment> No priority field found → falling back to "id". '
                . 'LIKE on a non-text id is cast to text, but set #[ColumnFilter(searchFields: [...])] for useful matching'
            );
        }
    }

    /**
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function showExplicitSearchFields(SymfonyStyle $io, ORM\ClassMetadata $metadata, string $column): bool
    {
        $reflection = new ReflectionClass($metadata->getName());
        $property = PropertyReflection::find($reflection, $column);
        if ($property === null) {
            return false;
        }

        $attribute = AttributeHelper::getColumnFilterAttribute($metadata->getName(), $column);
        if ($attribute === null) {
            return false;
        }

        $searchFields = $attribute->searchFields;
        if (empty($searchFields)) {
            return false;
        }

        $io->text(sprintf(
            '  <info>✓</info> Explicitly set via #[ColumnFilter(searchFields: ["%s"])]',
            implode('", "', $searchFields)
        ));

        return true;
    }

    /**
        * @param array<int, string> $targetFields
     */
    private function showPrioritySearchField(SymfonyStyle $io, array $targetFields): bool
    {
        foreach (EntityHelper::LABEL_PROPERTIES as $priorityField) {
            if (in_array($priorityField, $targetFields, true)) {
                $io->text(sprintf(
                    '  <info>✓</info> Found "%s" in priority list [%s] → using it',
                    $priorityField,
                    implode(', ', EntityHelper::LABEL_PROPERTIES)
                ));

                return true;
            }

            $io->text(sprintf(
                '  <comment>○</comment> Field "%s" not found in target entity',
                $priorityField
            ));
        }

        return false;
    }

    /**
     * @param class-string $entityClass
     * @param array<string, array<string, mixed>> $configuredFilters
     */
    private function showSkippedProperties(SymfonyStyle $io, string $entityClass, array $configuredFilters): void
    {
        $reflection = new ReflectionClass($entityClass);
        $metadata = $this->entityManager->getClassMetadata($entityClass);

        $skipped = $this->collectSkippedProperties($reflection, $metadata, $configuredFilters);

        if (empty($skipped)) {
            return;
        }

        $io->section('Skipped Properties');
        foreach ($skipped as $propertyName => $reasons) {
            $io->text(sprintf('<comment>%s</comment>:', $propertyName));
            foreach ($reasons as $reason) {
                $io->text(sprintf('  <comment>○</comment> %s', $reason));
            }
        }
    }

    /**
     * Collect skipped properties with their skip reasons.
     *
     * @param ReflectionClass<object> $reflection
     * @param ORM\ClassMetadata<object> $metadata
     * @param array<string, array<string, mixed>> $configuredFilters
     * @return array<string, list<string>>
     */
    private function collectSkippedProperties(
        ReflectionClass $reflection,
        ORM\ClassMetadata $metadata,
        array $configuredFilters
    ): array {
        $skipped = [];

        foreach (PropertyReflection::all($reflection) as $property) {
            $propertyName = $property->getName();

            if (isset($configuredFilters[$propertyName])) {
                continue;
            }

            $reasons = $this->getSkipReasons($property, $metadata);

            if (!empty($reasons)) {
                $skipped[$propertyName] = $reasons;
            }
        }

        return $skipped;
    }

    /**
     * Get reasons why a property was skipped.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @return list<string>
     */
    private function getSkipReasons(\ReflectionProperty $property, ORM\ClassMetadata $metadata): array
    {
        $reasons = [];
        $propertyName = $property->getName();
        $attribute = AttributeHelper::getColumnFilterAttribute(
            $property->getDeclaringClass()->getName(),
            $propertyName,
        );

        if (!$metadata->hasField($propertyName) && !$metadata->hasAssociation($propertyName)) {
            $reasons[] = 'Not a Doctrine field or association';
        }

        if ($attribute !== null && !$attribute->enabled) {
            $reasons[] = '#[ColumnFilter(enabled: false)]';
        }

        if ($this->isUnfilteredCollectionAssociation($metadata, $propertyName, $attribute !== null)) {
            $reasons[] = 'Collection association (OneToMany/ManyToMany) - add #[ColumnFilter] to enable';
        }

        return $reasons;
    }

    /**
     * Check if property is a collection association without ColumnFilter attribute.
     *
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function isUnfilteredCollectionAssociation(
        ORM\ClassMetadata $metadata,
        string $propertyName,
        bool $hasAttribute,
    ): bool {
        if (!$metadata->hasAssociation($propertyName)) {
            return false;
        }

        $assocType = $metadata->getAssociationMapping($propertyName)['type'] ?? 0;
        $isCollection = $assocType === ORM\ClassMetadata::ONE_TO_MANY || $assocType === ORM\ClassMetadata::MANY_TO_MANY;

        return $isCollection && !$hasAttribute;
    }

    /**
     * @return class-string|null
     */
    private function resolveEntityClass(string $entityClass): ?string
    {
        // If it's already a full class name
        if (class_exists($entityClass)) {
            return $entityClass;
        }

        // Try to find by short name
        $allMetadata = $this->entityManager->getMetadataFactory()->getAllMetadata();

        foreach ($allMetadata as $metadata) {
            $className = $metadata->getName();
            if (ObjectHelper::getClassName($className) === $entityClass) {
                return $className;
            }
        }

        // Try common namespace patterns
        $commonNamespaces = ['App\\Entity\\', 'App\\Domain\\Entity\\'];
        foreach ($commonNamespaces as $namespace) {
            $fullClass = $namespace . $entityClass;
            if (class_exists($fullClass)) {
                return $fullClass;
            }
        }

        return null;
    }

    private function stringifyConfigValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private function getStringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $strings = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $strings[] = $item;
            }
        }

        return $strings;
    }
}
