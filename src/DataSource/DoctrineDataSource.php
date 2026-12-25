<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Utils\Text;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\PaginatedResult;
use Kachnitel\DataSourceContracts\SearchAwareDataSourceInterface;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\CouplingBetweenObjects;

/**
 * Data source for Doctrine entities.
 */
#[SuppressWarnings(CouplingBetweenObjects::class)]
class DoctrineDataSource implements DataSourceInterface, SearchAwareDataSourceInterface
{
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

    private ?ColumnPathResolver $pathResolver = null;

    /**
     * @param class-string $entityClass Fully-qualified entity class name
     */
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
                    ? $this->checkSortField($customColumns[$columnName], $sortFields[$columnName])
                    : $customColumns[$columnName];
                continue;
            }

            if ($this->paths()->isPath($this->entityClass, $columnName)) {
                $this->columnsCache[$columnName] = $this->pathColumn($columnName);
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

        $legacyFilters      = $this->filterMetadataProvider->getFilters($this->entityClass);
        $filterableColumns  = $this->adminAttribute->getFilterableColumns();
        $this->filtersCache = [];

        foreach ($legacyFilters as $name => $config) {
            /** @var array{type?: string, label?: string|null, placeholder?: string|null, operator?: string, options?: array<string>|null, enumClass?: string|null, showAllOption?: bool, multiple?: bool, searchFields?: array<string>|null, priority?: int, enabled?: bool, excludeFromGlobalSearch?: bool, targetClass?: string|null} $config */
            if ($filterableColumns !== null && !in_array($name, $filterableColumns, true)) {
                continue;
            }

            $this->filtersCache[$name] = $this->filterConverter->convert($name, $config);
        }

        $this->addPathAndCustomFilters($filterableColumns);

        return $this->filtersCache;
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

    public function supportsAction(string $action): bool
    {
        return match ($action) {
            'index', 'show', 'new', 'edit', 'delete' => true,
            'batch_delete'      => $this->adminAttribute->isEnableBatchActions(),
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

        if ($this->paths()->isPath($this->entityClass, $field)) {
            return $this->pathValue($item, $this->paths()->resolve($this->entityClass, $field));
        }

        return $this->itemValueResolver->resolve(
            $item,
            $field,
            $this->em->getClassMetadata($this->entityClass),
        );
    }

    // ── Related columns ────────────────────────────────────────────────────────

    private function paths(): ColumnPathResolver
    {
        return $this->pathResolver ??= new ColumnPathResolver($this->em);
    }

    private function pathColumn(string $name): ColumnMetadata
    {
        $path = $this->paths()->resolve($this->entityClass, $name);

        return new ColumnMetadata(
            name: $name,
            label: Text::humanize(str_replace('.', '_', $name)),
            type: $this->columnTypeMapper->getColumnType($this->em->getClassMetadata($path->leafClass), $path->leaf),
            sortable: !$path->leafIsAssociation,
        );
    }

    /**
     * Fails early on a bad sortField. A relation can be filtered on but not sorted by.
     */
    private function checkSortField(ColumnMetadata $column, string $sortField): ColumnMetadata
    {
        if (!$this->paths()->resolve($this->entityClass, $sortField)->leafIsAssociation) {
            return $column;
        }

        return new ColumnMetadata(
            name: $column->name,
            label: $column->label,
            type: $column->type,
            sortable: false,
            template: $column->template,
        );
    }

    private function pathValue(object $item, ColumnPath $path): mixed
    {
        foreach ($path->associations as $hop) {
            $item = $this->itemValueResolver->resolve($item, $hop['property'], $this->em->getClassMetadata($hop['class']));
            if (!is_object($item)) {
                return null;
            }
        }

        return $this->itemValueResolver->resolve($item, $path->leaf, $this->em->getClassMetadata($path->leafClass));
    }

    /**
     * Path columns take the filter of their target property. Custom columns are
     * filterable only through their sortField.
     *
     * @param array<string>|null $filterableColumns
     */
    private function addPathAndCustomFilters(?array $filterableColumns): void
    {
        $custom     = $this->customColumnProvider->getCustomColumns($this->entityClass);
        $sortFields = $this->customColumnProvider->getSortFields($this->entityClass);

        foreach (array_keys($custom) as $name) {
            unset($this->filtersCache[$name]);
        }

        foreach ($this->adminAttribute->getColumns() ?? array_keys($custom) as $name) {
            $target = isset($custom[$name]) ? ($sortFields[$name] ?? null) : null;
            if (!isset($custom[$name]) && $this->paths()->isPath($this->entityClass, $name)) {
                $target = $name;
            }

            if ($target === null || ($filterableColumns !== null && !in_array($name, $filterableColumns, true))) {
                continue;
            }

            $path = $this->paths()->resolve($this->entityClass, $target);
            if ($this->em->getClassMetadata($path->leafClass)->isCollectionValuedAssociation($path->leaf)) {
                continue;
            }

            /** @var array{type?: string, label?: string|null, enabled?: bool, priority?: int}|null $config */
            $config = $this->filterMetadataProvider->getFilterForProperty($path->leafClass, $path->leaf);
            if ($config === null || !($config['enabled'] ?? true)) {
                continue;
            }

            $config['label'] = isset($custom[$name]) ? $custom[$name]->label : Text::humanize(str_replace('.', '_', $name));
            $this->filtersCache[$name] = $this->filterConverter->convert($name, $config);
        }

        uasort($this->filtersCache, static fn ($a, $b): int => $a->priority <=> $b->priority);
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

        $columns = $this->getColumns();
        $labels  = [];

        foreach ($searchableFields as $field) {
            if (isset($columns[$field])) {
                $labels[] = $columns[$field]->label;
            }
        }

        return $labels;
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
