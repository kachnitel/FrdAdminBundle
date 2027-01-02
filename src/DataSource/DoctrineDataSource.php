<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\FilterMetadata;
use Kachnitel\DataSourceContracts\PaginatedResult;
use Kachnitel\DataSourceContracts\SearchAwareDataSourceInterface;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\CouplingBetweenObjects;
use PHPMD\Rule\Design\ExcessiveParameterList;

/**
 * Data source for Doctrine entities.
 *
 * @internal
 */
#[SuppressWarnings(CouplingBetweenObjects::class)]
class DoctrineDataSource implements BatchActionDataSourceInterface, SearchAwareDataSourceInterface
{
    use BatchDeleteActionTrait {
        getBatchActions as private deleteActions;
    }

    private ?string $shortName = null;

    /** @var array<string, ColumnMetadata>|null */
    private ?array $columnsCache = null;

    /** @var array<string, \Kachnitel\DataSourceContracts\FilterMetadata>|null */
    private ?array $filtersCache = null;

    /** @var list<string|\Kachnitel\DataSourceContracts\ColumnGroup>|null */
    private ?array $columnGroupsCache = null;

    /**
     * Optional pre-built DQL WHERE fragment injected by EntityList when archive
     * filtering is active (e.g. 'e.deletedAt IS NULL' or 'e.archived = false').
     *
     * Set via setArchiveDqlCondition() before calling query().
     * Cleared automatically after each query() call so stale conditions
     * do not leak into subsequent renders.
     */
    private ?string $archiveDqlCondition = null;

    /**
     * Optional pre-built DQL WHERE fragment restricting the list to one owner
     * entity's collection (see CollectionScopeResolver), plus its bound parameters.
     *
     * Set via setScopeCondition() before calling query(); consumed and cleared by
     * query() exactly like the archive condition. DataSource instances are shared
     * through DataSourceRegistry, so a scope must never outlive the query it was
     * set for.
     */
    private ?string $scopeDqlCondition = null;

    /** @var array<string, mixed> */
    private array $scopeParameters = [];

    /**
     * Optional repository method returning the base QueryBuilder (alias `e`), set by
     * EntityList from its `repositoryMethod` prop.
     *
     * Consumed and cleared by query() like the conditions above: instances are shared
     * through DataSourceRegistry, so it must never outlive the query it was set for.
     */
    private ?string $repositoryMethod = null;

    /**
     * @param class-string $entityClass Fully-qualified entity class name
     */
    #[SuppressWarnings(ExcessiveParameterList::class)]
    public function __construct(
        private readonly string $entityClass,
        private readonly Admin $adminAttribute,
        private readonly EntityManagerInterface $em,
        private readonly EntityListQueryService $queryService,
        private readonly FilterMetadataProvider $filterMetadataProvider,
        private readonly DoctrineCustomColumnProvider $customColumnProvider,
        private readonly DoctrineColumnAttributeProvider $columnAttributeProvider,
        private readonly DoctrineColumnTypeMapper $columnTypeMapper,
        private readonly DoctrineFilterConverter $filterConverter,
        private readonly DoctrineItemValueResolver $itemValueResolver,
        private readonly DoctrineRelatedColumnProvider $relatedColumns,
    ) {}

    // ── Archive condition ──────────────────────────────────────────────────────

    /**
     * Set a pre-built DQL WHERE fragment for archive filtering.
     *
     * Called by EntityList when it determines the archive condition from
     * ArchiveService.  The condition is applied as an additional andWhere()
     * in the next query() call.
     *
     * Only DoctrineDataSource supports this; custom DataSources are unaffected.
     */
    public function setArchiveDqlCondition(?string $condition): void
    {
        $this->archiveDqlCondition = $condition;
    }

    /**
     * Entity class this data source lists. EntityList compares it with a collection
     * scope's target so a scope can never be applied to a different entity's list.
     *
     * @return class-string
     */
    public function getEntityClass(): string
    {
        return $this->entityClass;
    }

    // --- Repository method -----------------------------------------------------

    /**
     * Set the repository method providing the base QueryBuilder for the next query().
     * Pass null to use the default `createQueryBuilder('e')`.
     */
    public function setRepositoryMethod(?string $method): void
    {
        $this->repositoryMethod = $method;
    }

    // ── Scope condition ────────────────────────────────────────────────────────

    /**
     * Set a pre-built DQL WHERE fragment (and its parameters) restricting the next
     * query() to one owner entity's collection. Pass null to clear.
     *
     * @param array<string, mixed> $parameters
     */
    public function setScopeCondition(?string $dql, array $parameters = []): void
    {
        $this->scopeDqlCondition = $dql;
        $this->scopeParameters   = $parameters;
    }

    // ── DataSourceInterface ────────────────────────────────────────────────────

    public function getIdentifier(): string
    {
        return $this->getShortName();
    }

    public function getLabel(): string
    {
        return $this->adminAttribute->getLabel()
            ?? $this->getShortName();
    }

    public function getIcon(): ?string
    {
        return $this->adminAttribute->getIcon();
    }

    public function getColumns(): array
    {
        if ($this->columnsCache !== null) {
            return $this->columnsCache;
        }

        $metadata      = $this->em->getClassMetadata($this->entityClass);
        $customColumns = $this->customColumnProvider->getCustomColumns($this->entityClass);
        $columnAttrs   = $this->columnAttributeProvider->getColumnAttributes($this->entityClass);

        $sortFields    = $this->customColumnProvider->getSortFields($this->entityClass);

        $this->columnsCache = [];

        foreach ($this->getColumnNames($metadata, $customColumns) as $columnName) {
            if (isset($customColumns[$columnName])) {
                $this->columnsCache[$columnName] = isset($sortFields[$columnName])
                    ? $this->relatedColumns->checkSortField($this->entityClass, $customColumns[$columnName], $sortFields[$columnName])
                    : $customColumns[$columnName];
                continue;
            }

            if ($this->relatedColumns->isPath($this->entityClass, $columnName)) {
                $this->columnsCache[$columnName] = $this->relatedColumns->getColumn($this->entityClass, $columnName);
                continue;
            }

            $this->columnsCache[$columnName] = ColumnMetadata::create(
                name: $columnName,
                type: $this->columnTypeMapper->getColumnType($metadata, $columnName),
                sortable: $metadata->hasField($columnName),
                group: $columnAttrs[$columnName]->group ?? null,
            );
        }

        return $this->columnsCache;
    }

    public function getColumnGroups(): array
    {
        return $this->columnGroupsCache ??= $this->columnAttributeProvider->build(
            $this->getColumns(),
            $this->columnAttributeProvider->getGroupAttributes($this->entityClass),
        );
    }

    public function getFilters(): array
    {
        if ($this->filtersCache !== null) {
            return $this->filtersCache;
        }

        $legacyFilters     = $this->filterMetadataProvider->getFilters($this->entityClass);
        $filterableColumns = $this->adminAttribute->getFilterableColumns();
        $filters           = [];

        foreach ($legacyFilters as $name => $config) {
            /** @var array{type?: string, label?: string|null, placeholder?: string|null, operator?: string, options?: array<string>|null, enumClass?: string|null, showAllOption?: bool, multiple?: bool, searchFields?: array<string>|null, priority?: int, enabled?: bool, excludeFromGlobalSearch?: bool, targetClass?: string|null} $config */
            if ($filterableColumns !== null && !in_array($name, $filterableColumns, true)) {
                continue;
            }

            $filters[$name] = $this->filterConverter->convert($name, $config);
        }

        // Custom columns filter only through their sortField, never the property they replace
        $filters = array_diff_key($filters, $this->customColumnProvider->getCustomColumns($this->entityClass))
            + $this->relatedColumns->getFilters(
                $this->entityClass,
                $this->adminAttribute->getColumns(),
                $filterableColumns,
            );

        uasort($filters, static fn (FilterMetadata $a, FilterMetadata $b): int => $a->priority <=> $b->priority);

        return $this->filtersCache = $filters;
    }

    public function getDefaultSortBy(): string
    {
        return $this->adminAttribute->getSortBy() ?? 'id';
    }

    public function getDefaultSortDirection(): string
    {
        return $this->adminAttribute->getSortDirection() ?? 'DESC';
    }

    public function getDefaultItemsPerPage(): int
    {
        return $this->adminAttribute->getItemsPerPage() ?? 20;
    }

    public function query(
        string $search,
        array $filters,
        string $sortBy,
        string $sortDirection,
        int $page,
        int $itemsPerPage,
    ): PaginatedResult {
        // Consume and clear the archive and scope conditions so they don't leak
        // into subsequent renders if the DataSource instance is reused.
        $archiveDqlCondition       = $this->archiveDqlCondition;
        $this->archiveDqlCondition = null;

        $scopeDqlCondition       = $this->scopeDqlCondition;
        $scopeParameters         = $this->scopeParameters;
        $this->scopeDqlCondition = null;
        $this->scopeParameters   = [];

        $repositoryMethod       = $this->repositoryMethod;
        $this->repositoryMethod = null;

        $sortFields = $this->customColumnProvider->getSortFields($this->entityClass);

        $filterMetadata = [];
        foreach ($this->getFilters() as $name => $filter) {
            $filterMetadata[$name] = $filter->toArray();
            if (isset($sortFields[$name])) {
                $filterMetadata[$name]['path'] = $sortFields[$name];
            }
        }

        $result = $this->queryService->getEntities(
            entityClass: $this->entityClass,
            repositoryMethod: $repositoryMethod,
            search: $search,
            columnFilters: $filters,
            filterMetadata: $filterMetadata,
            sortBy: $sortFields[$sortBy] ?? $sortBy,
            sortDirection: $sortDirection,
            page: $page,
            itemsPerPage: $itemsPerPage,
            archiveDqlCondition: $archiveDqlCondition,
            scopeDqlCondition: $scopeDqlCondition,
            scopeParameters: $scopeParameters,
        );

        return PaginatedResult::fromQueryResult($result, $itemsPerPage);
    }

    public function find(string|int $id): ?object
    {
        return $this->em->getRepository($this->entityClass)->find($id);
    }

    /** @return list<BatchAction> */
    public function getBatchActions(): array
    {
        return $this->adminAttribute->isEnableBatchActions() ? $this->deleteActions() : [];
    }

    public function executeBatchAction(string $name, array $items): array
    {
        if ($name !== 'delete') {
            throw new \InvalidArgumentException(sprintf('Unknown batch action "%s".', $name));
        }

        foreach ($items as $item) {
            $this->em->remove($item);
        }

        $this->em->flush();

        return array_keys($items);
    }

    public function supportsAction(string $action): bool
    {
        return match ($action) {
            'index', 'show', 'new', 'edit', 'delete' => true,
            'column_visibility' => $this->adminAttribute->isEnableColumnVisibility(),
            default             => false,
        };
    }

    public function getIdField(): string
    {
        return $this->em->getClassMetadata($this->entityClass)->getSingleIdentifierFieldName();
    }

    public function getItemId(object $item): string|int
    {
        $metadata = $this->em->getClassMetadata($this->entityClass);
        $idField  = $metadata->getSingleIdentifierFieldName();

        $value = $metadata->getFieldValue($item, $idField);

        if (!is_int($value) && !is_string($value)) {
            throw new \UnexpectedValueException('Entity identifier must be an integer or string.');
        }

        return $value;
    }

    public function getItemValue(object $item, string $field): mixed
    {
        $customColumns = $this->customColumnProvider->getCustomColumns($this->entityClass);
        if (isset($customColumns[$field])) {
            return null;
        }

        if ($this->relatedColumns->isPath($this->entityClass, $field)) {
            return $this->relatedColumns->getValue($item, $this->entityClass, $field);
        }

        return $this->itemValueResolver->resolve(
            $item,
            $field,
            $this->em->getClassMetadata($this->entityClass),
        );
    }

    /**
     * @return array<string>
     */
    public function getGlobalSearchColumnLabels(): array
    {
        $searchableFields = $this->queryService->getSearchableFieldNames($this->entityClass);

        if ($searchableFields === []) {
            return [];
        }

        $columns    = $this->getColumns();
        $sortFields = $this->customColumnProvider->getSortFields($this->entityClass);
        $labels     = [];

        foreach ($searchableFields as $field) {
            // A custom column is searched through its sortField, not its own name
            $names = array_filter(
                array_keys($columns),
                fn (string $name): bool => $name === $field || ($sortFields[$name] ?? null) === $field,
            );
            // Otherwise the field sits behind a relation column, e.g. "customer.name"
            $names = $names ?: array_filter(
                array_keys($columns),
                fn (string $name): bool => str_starts_with($field, $name . '.'),
            );

            foreach ($names as $name) {
                $labels[$name] = $columns[$name]->label;
            }
        }

        return array_values($labels);
    }

    public function getAdminAttribute(): Admin
    {
        return $this->adminAttribute;
    }

    public function getShortName(): string
    {
        return $this->shortName ??= ObjectHelper::getClassName($this->entityClass);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    /**
     * Determine the ordered list of column names to expose.
     *
     * Priority: explicit #[Admin(columns:)] → all Doctrine columns minus excludeColumns
     * → append any custom columns not already in the list.
     *
     * @param ClassMetadata<object>         $metadata
     * @param array<string, ColumnMetadata> $customColumns
     * @return array<string>
     */
    private function getColumnNames(ClassMetadata $metadata, array $customColumns): array
    {
        if ($this->adminAttribute->getColumns() !== null) {
            return $this->adminAttribute->getColumns();
        }

        $allDoctrineColumns = array_merge(
            $metadata->getFieldNames(),
            $metadata->getAssociationNames(),
        );

        if ($this->adminAttribute->getExcludeColumns() !== null) {
            $excludeColumns     = $this->adminAttribute->getExcludeColumns();
            $allDoctrineColumns = array_values(
                array_filter($allDoctrineColumns, fn (string $col): bool => !in_array($col, $excludeColumns))
            );
        }

        $customNames = array_keys($customColumns);
        $extraCustom = array_values(
            array_filter($customNames, fn (string $name): bool => !in_array($name, $allDoctrineColumns))
        );

        return array_merge($allDoctrineColumns, $extraCustom);
    }
}
