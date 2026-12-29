<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;

/**
 * Handles column permission filtering for entity lists.
 *
 * Combines data source column/filter metadata with per-column permission
 * checks to produce the set of columns and filters a user is allowed to see.
 * Uses the ADMIN_SHOW action to determine column visibility in list views.
 *
 * @internal
 */
class EntityListColumnService
{
    public function __construct(
        private readonly ColumnPermissionService $columnPermissionService,
        private readonly ListQueryColumnGuard $columnGuard,
    ) {}

    /**
     * Get columns filtered by user permissions.
     *
     * For non-Doctrine data sources (entityClass = ''), all columns are returned.
     * For Doctrine entities, columns the user cannot ADMIN_SHOW are excluded.
     *
     * @return array<int|string, string>
     */
    public function getPermittedColumns(DataSourceInterface $dataSource, string $entityClass): array
    {
        $allColumns = array_keys($dataSource->getColumns());

        // The data source is what actually lists the rows: trust its class over the
        // caller-supplied string so an empty entityClass can't bypass column permissions.
        if ($dataSource instanceof DoctrineDataSource) {
            $entityClass = $dataSource->getEntityClass();
        }

        if ($entityClass === '') {
            return $allColumns;
        }

        /** @var class-string $entityClass */
        $denied = $this->columnPermissionService->getDeniedColumnsForAction(
            $entityClass,
            AdminEntityVoter::ADMIN_SHOW
        );

        return array_values(array_filter(
            $allColumns,
            fn(string $col): bool => !in_array($col, $denied, true)
                // A related column is only visible if every segment of its path is
                && (!str_contains($col, '.') || $this->columnGuard->canViewPath($entityClass, $col))
        ));
    }

    /**
     * Get filter metadata filtered by user permissions.
     *
     * Only returns filters for columns the user is permitted to see.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getPermittedFilters(DataSourceInterface $dataSource, string $entityClass): array
    {
        $permittedColumns = $this->getPermittedColumns($dataSource, $entityClass);
        $result = [];

        foreach ($dataSource->getFilters() as $name => $filter) {
            if (in_array($name, $permittedColumns, true)) {
                $result[$name] = $filter->toArray();
            }
        }

        return $result;
    }
}
