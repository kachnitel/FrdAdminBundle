<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Components;

use Kachnitel\AdminBundle\Utils\EntityId;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\AdminBundle\Archive\ArchiveConfig;
use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\AdminBundle\Config\EntityListConfig;
use Kachnitel\DataSourceContracts\ColumnGroup;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\DataSourceContracts\SearchAwareDataSourceInterface;
use Kachnitel\AdminBundle\Service\EntityListBatchService;
use Kachnitel\AdminBundle\Service\EntityListColumnService;
use Kachnitel\AdminBundle\Service\EntityListPermissionService;
use Kachnitel\AdminBundle\Service\Preferences\AdminPreferencesStorageInterface;
use Kachnitel\AdminBundle\Service\Preferences\ColumnVisibilityPreferenceTrait;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\CollectionScopeResolver;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\DataSourceContracts\PaginatedResult;
use Kachnitel\DataSourceContracts\PaginationInfo;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\CouplingBetweenObjects;
use PHPMD\Rule\Design\ExcessiveClassComplexity;
use PHPMD\Rule\Design\TooManyFields;
use PHPMD\Rule\Design\TooManyMethods;
use PHPMD\Rule\Design\TooManyPublicMethods;
use PHPMD\Rule\ExcessivePublicCount;

/**
 * LiveComponent for reactive entity lists — list state is bound to the URL.
 * EntityListEmbedded inherits this behavior and overrides URL-bound props.
 *
 * ## Scoped lists
 *
 * A non-empty `scope` ({ownerClass, ownerId, property}) restricts the list to one
 * owner entity's collection. It is a non-writable LiveProp (signed — not
 * client-modifiable) and is authorized and translated by CollectionScopeResolver on
 * every query. See docs/COLLECTION_DIALOG.md.
 *
 * ## PHPMD suppressions (re-audited, issue #22)
 *
 * They stay: no service extraction brings any of these under its threshold.
 * - TooManyPublicMethods / ExcessivePublicCount: public members are almost all
 *   template-facing or framework-invoked (LiveActions, listeners, hooks).
 */
#[SuppressWarnings(TooManyPublicMethods::class)]
#[SuppressWarnings(ExcessivePublicCount::class)]
/** the component is the composition root for the list's services and data source types. */
#[SuppressWarnings(CouplingBetweenObjects::class)]
/** the LiveProps alone fill the limit, before any dependency. */
#[SuppressWarnings(TooManyFields::class)]
/**
 * spread across many small methods; extracting the largest ones would not be enough.
 *
 * The component name and embedding props are public API (docs/PUBLIC_API.md);
 * this class is not.
 *
 * @internal
 */
#[SuppressWarnings(ExcessiveClassComplexity::class)]
#[SuppressWarnings(TooManyMethods::class)]
#[AsLiveComponent('K:Admin:EntityList', template: '@KachnitelAdmin/components/EntityList.html.twig')]
class EntityList
{
    public const SORT_ASC = 'ASC';
    public const SORT_DESC = 'DESC';

    use DefaultActionTrait;
    use ColumnVisibilityPreferenceTrait;

    #[LiveProp(writable: true, url: true)]
    public string $search = '';

    #[LiveProp(writable: true, url: true)]
    public string $sortBy = 'id';

    #[LiveProp(writable: true, url: true)]
    public string $sortDirection = self::SORT_DESC;

    /** @var array<string, mixed> */
    #[LiveProp(writable: true, url: true, onUpdated: 'onColumnFiltersUpdated')]
    public array $columnFilters = [];

    #[LiveProp(writable: true, url: true)]
    public int $page = 1;

    #[LiveProp(writable: true, url: true)]
    public int $itemsPerPage;

    /** @var array<string> Stored as strings to match browser form values from data-model */
    #[LiveProp(writable: true)]
    public array $selectedIds = [];

    /** @var array<string> */
    #[LiveProp(writable: true)]
    public array $hiddenColumns = [];

    #[LiveProp]
    public ?string $dataSourceId = null;

    /**
     * Fully-qualified entity class name (e.g. App\Entity\Product).
     *
     * Optional when entityShortClass is set — resolveEntityClass() derives it
     * automatically from entityShortClass + the configured
     * kachnitel_admin.entity_namespace. Pass this explicitly only to override
     * that default, e.g. for an entity living outside the configured namespace.
     */
    #[LiveProp]
    public string $entityClass = '';

    #[LiveProp]
    public string $entityShortClass = '';

    #[LiveProp]
    public ?string $repositoryMethod = null;

    /**
     * Native mixed because LiveProp does not support union types.
     *
     * @var int|string|null
     */
    #[LiveProp(writable: true)]
    public mixed $editingRowId = null;

    /**
     * When true, archived/soft-deleted records are shown alongside active ones.
     */
    #[LiveProp(writable: true, url: true)]
    public bool $showArchived = false;

    /**
     * Restricts the list to one owner entity's collection:
     * {ownerClass: class-string, ownerId: int|string, property: string}.
     *
     * Non-writable, so the signed LiveProp cannot be altered client-side.
     * Empty = unscoped.
     *
     * @var array<string, mixed>
     */
    #[LiveProp]
    public array $scope = [];

    /** @var array<int> */
    public array $allowedItemsPerPage;

    /**
     * @var array{
     *     queryResult?: PaginatedResult,
     *     filterMetadata?: array<string, array<string, mixed>>,
     *     columns?: array<int|string, string>,
     *     columnSlots?: list<string|ColumnGroup>,
     *     dataSource?: DataSourceInterface,
     *     visibilityLoaded?: bool,
     *     scope?: array{0: string, 1: array<string, mixed>}
     * }
     */
    private array $cache = [];

    public function __construct(
        public readonly EntityListPermissionService $permissionService,
        private EntityListConfig $config,
        private DataSourceRegistry $dataSourceRegistry,
        private EntityListBatchService $batchService,
        private AdminPreferencesStorageInterface $preferencesStorage,
        private EntityListColumnService $columnService,
        private ArchiveService $archiveService,
        private ObjectAuthorizationChecker $objectAuthChecker,
        private CollectionScopeResolver $scopeResolver,
    ) {
        $this->itemsPerPage = $this->config->defaultItemsPerPage;
        $this->allowedItemsPerPage = $this->config->allowedItemsPerPage;
    }

    // ── Security ───────────────────────────────────────────────────────────────

    #[PostHydrate]
    public function checkPermissions(): void
    {
        $identifier = $this->dataSourceId ?? $this->entityShortClass;

        if (!$this->permissionService->canViewList($identifier)) {
            throw new AccessDeniedException(sprintf('Access denied to view %s.', $identifier));
        }

        // Authorize the scope on every hydration too, not only when a query runs.
        $this->resolveScope();
    }

    /**
     * Normalize selectedIds to strings after hydration.
     *
     * Browser form values from data-model="selectedIds[]" are always strings.
     * Doctrine entity IDs returned by getEntityId() are ints. Without normalization,
     * Twig's strict `in` check fails (5 in ["5"] = false), checkboxes never render
     * as checked, and the selection is wiped on every LiveComponent re-render.
     */
    #[PostHydrate]
    public function normalizeSelectedIds(): void
    {
        $this->selectedIds = array_map('strval', $this->selectedIds);
    }

    // ── Entity Class Resolution ────────────────────────────────────────────────

    /**
     * Derive entityClass from entityShortClass and the configured entity
     * namespace when the caller hasn't passed entityClass explicitly.
     *
     * Lets <twig:K:Admin:EntityList entityShortClass="Product" /> work without
     * also passing the FQCN — the common case, since #[Admin] entities are
     * always resolved via entityShortClass first anyway (see
     * resolveDataSource()). Passing entityClass explicitly still works and
     * takes priority, for the rare case of an entity living outside
     * kachnitel_admin.entity_namespace.
     *
     * Declared before loadColumnVisibility() in PostHydrate order: that hook
     * can trigger a resolveDataSource() call whose on-demand-creation fallback
     * needs entityClass already resolved.
     */
    #[PostMount]
    #[PostHydrate]
    public function resolveEntityClass(): void
    {
        if ($this->dataSourceId !== null && $this->dataSourceId !== '') {
            $this->adoptDoctrineDataSource();

            return;
        }

        if ($this->entityClass === '' && $this->entityShortClass !== '') {
            $this->entityClass = $this->config->entityNamespace . $this->entityShortClass;
        }
    }

    /**
     * A dataSourceId that resolves to a DoctrineDataSource is just another way to
     * name a Doctrine entity list. Take the class from the data source (the thing
     * that actually queries) so archive, inline edit, batch gating and
     * #[ColumnPermission] keep working. Custom sources are left untouched.
     */
    private function adoptDoctrineDataSource(): void
    {
        $dataSource = $this->resolveDataSource();
        if (!$dataSource instanceof DoctrineDataSource) {
            return;
        }

        $this->entityClass = $dataSource->getEntityClass();
        if ($this->entityShortClass === '') {
            $this->entityShortClass = $dataSource->getShortName();
        }
    }

    /**
     * Whether this list is embedded in another page or dialog (EntityListEmbedded).
     * Cell templates use it to avoid nesting collection dialogs: see EmitsToListTrait.
     */
    public function isEmbedded(): bool
    {
        return false;
    }

    // ── Event scoping ──────────────────────────────────────────────────────────

    /**
     * Registered component name of the concrete list class (e.g. K:Admin:EntityList or
     * K:Admin:EntityListEmbedded). Templates pass it to the filters and batch actions
     * so their emitUp() events reach only lists of this kind — see EmitsToListTrait.
     */
    public function getListComponentName(): string
    {
        $class = new \ReflectionClass(static::class);
        do {
            foreach (AttributeHelper::getAttributeArguments($class->getName(), AsLiveComponent::class) as $arguments) {
                $name = $arguments['name'] ?? $arguments[0] ?? null;

                return is_string($name) ? $name : ObjectHelper::getClassName($class->getName());
            }
        } while (($class = $class->getParentClass()) !== false);

        return 'K:Admin:EntityList';
    }

    // ── Scope ──────────────────────────────────────────────────────────────────

    /**
     * Authorize and translate the `scope` LiveProp. Null when unscoped.
     *
     * @return array{0: string, 1: array<string, mixed>}|null [DQL fragment, parameters]
     */
    private function resolveScope(): ?array
    {
        if ($this->scope === []) {
            return null;
        }

        // The list's own entity: the scope's collection target must be it. Resolved from
        // the data source (not entityShortClass + namespace), which is what actually queries.
        $this->resolveEntityClass();
        $dataSource = $this->resolveDataSource();
        if (!$dataSource instanceof DoctrineDataSource) {
            throw new \LogicException('Scoped lists require a Doctrine data source.');
        }

        return $this->cache['scope'] ??= $this->scopeResolver->resolve($this->scope, $dataSource->getEntityClass());
    }

    // ── Data Source Resolution ─────────────────────────────────────────────────

    private function resolveDataSource(): DataSourceInterface
    {
        return $this->cache['dataSource'] ??= $this->dataSourceRegistry->resolve(
            $this->dataSourceId,
            $this->entityShortClass,
            $this->entityClass,
        );
    }

    public function getDataSource(): DataSourceInterface
    {
        return $this->resolveDataSource();
    }

    public function isDoctrineEntity(): bool
    {
        $this->resolveEntityClass();

        if (empty($this->dataSourceId)) {
            return $this->entityClass !== '' || $this->entityShortClass !== '';
        }

        return $this->getDataSource() instanceof DoctrineDataSource;
    }

    public function canBatchDelete(): bool
    {
        return in_array('delete', array_column($this->getAvailableBatchActions(), 'name'), true);
    }

    /** Whether rows get checkboxes and the batch actions bar is shown. */
    public function canBatchSelect(): bool
    {
        return $this->getAvailableBatchActions() !== [] || $this->getProviderBatchActions() !== [];
    }

    /** @return list<BatchAction> */
    public function getProviderBatchActions(): array
    {
        $this->resolveEntityClass();

        return $this->batchService->getProviderActions($this->entityClass);
    }

    /**
     * The data source's own actions, without delete, which has its own button.
     *
     * @return list<BatchAction>
     */
    public function getDataSourceActions(): array
    {
        return array_values(array_filter(
            $this->getAvailableBatchActions(),
            static fn (BatchAction $action): bool => $action->name !== 'delete',
        ));
    }

    /** @return list<BatchAction> */
    private function getAvailableBatchActions(): array
    {
        $this->resolveEntityClass();

        return $this->batchService->getAvailableActions($this->getDataSource(), $this->entityClass, $this->entityShortClass);
    }

    /** @return array<string> */
    public function getGlobalSearchColumnLabels(): array
    {
        $dataSource = $this->getDataSource();

        if (!$dataSource instanceof SearchAwareDataSourceInterface) {
            return [];
        }

        return $dataSource->getGlobalSearchColumnLabels();
    }

    // ── Archive ────────────────────────────────────────────────────────────────

    /**
     * Resolved ArchiveConfig for the current entity, or null when not configured.
     * Exposed to Twig so templates can branch on `archiveConfig` without calling
     * resolveConfig() twice.
     */
    #[ExposeInTemplate('archiveConfig')]
    public function getArchiveConfig(): ?ArchiveConfig
    {
        if (!$this->isDoctrineEntity()) {
            return null;
        }

        /** @var class-string $entityClass */
        $entityClass = $this->entityClass;

        return $this->archiveService->resolveConfig($entityClass);
    }

    /**
     * Whether the current entity has archive filtering configured and the
     * current user has permission to toggle it.
     */
    public function canToggleArchive(): bool
    {
        if (!$this->isDoctrineEntity()) {
            return false;
        }

        return $this->permissionService->canToggleArchive($this->getArchiveConfig());
    }

    /**
     * Whether the given entity row should be visually marked as archived
     * (for CSS styling when showArchived=true).
     */
    public function isArchivedRow(object $entity): bool
    {
        if (!$this->showArchived || !$this->isDoctrineEntity()) {
            return false;
        }

        $config = $this->getArchiveConfig();
        if ($config === null) {
            return false;
        }

        return $this->archiveService->isArchived($entity, $config->expression);
    }

    #[LiveAction]
    public function toggleArchive(): void
    {
        if (!$this->canToggleArchive()) {
            throw new AccessDeniedException('Access denied for toggling archive visibility.');
        }

        $this->showArchived = !$this->showArchived;
        $this->page = 1;
        unset($this->cache['queryResult']);
    }

    // ── Queries ────────────────────────────────────────────────────────────────

    /** @return array<object> */
    public function getEntities(): array
    {
        if (isset($this->cache['queryResult'])) {
            return $this->cache['queryResult']->items;
        }

        $this->normalizeSort();

        $result = $this->prepareDataSource()->query(
            search: $this->search,
            filters: $this->columnFilters,
            sortBy: $this->sortBy,
            sortDirection: $this->sortDirection,
            page: $this->page,
            itemsPerPage: $this->itemsPerPage,
        );

        $this->cache['queryResult'] = $result;
        $this->page = $result->currentPage;

        return $result->items;
    }

    private function normalizeSort(): void
    {
        if (!$this->isSortableColumn($this->sortBy)) {
            $this->sortBy = $this->getDataSource()->getDefaultSortBy();
            $this->sortDirection = $this->getDataSource()->getDefaultSortDirection();
        }

        // Validated last: the data source default may itself be invalid
        if (!$this->validateSortDirection($this->sortDirection)) {
            $defaultDirection = $this->getDataSource()->getDefaultSortDirection();
            $this->sortDirection = $this->validateSortDirection($defaultDirection)
                ? $defaultDirection
                : self::SORT_DESC;
        }
    }

    private function validateSortDirection(string $sortDirection): bool
    {
        return in_array($sortDirection, [self::SORT_ASC, self::SORT_DESC], true);
    }

    /**
     * Apply archive, scope and repository method settings before querying.
     * Fails closed when a source cannot honour the scope or repository method.
     */
    private function prepareDataSource(): DataSourceInterface
    {
        $dataSource = $this->getDataSource();
        $repositoryMethod = $this->repositoryMethod === '' ? null : $this->repositoryMethod;

        if (!$dataSource instanceof DoctrineDataSource) {
            // Throws if a scope is set.
            $this->resolveScope();

            if ($repositoryMethod !== null) {
                throw new \LogicException('repositoryMethod requires a Doctrine data source.');
            }

            return $dataSource;
        }

        $this->applyArchiveCondition($dataSource);

        // Always set, so a stale value on a shared instance cannot leak into this query.
        $scope = $this->resolveScope();
        $dataSource->setScopeCondition($scope[0] ?? null, $scope[1] ?? []);
        $dataSource->setRepositoryMethod($repositoryMethod);

        return $dataSource;
    }

    private function applyArchiveCondition(DoctrineDataSource $dataSource): void
    {
        $config = $this->getArchiveConfig();
        if ($config === null) {
            return;
        }

        $dataSource->setArchiveDqlCondition($this->archiveService->buildDqlCondition(
            'e',
            $config->field,
            $config->doctrineType,
            $this->showArchived,
        ));
    }

    public function getPaginationInfo(): PaginationInfo
    {
        if (!isset($this->cache['queryResult'])) {
            $this->getEntities();
        }

        $queryResult = $this->cache['queryResult']
            ?? throw new \LogicException('queryResult not populated; call getEntities() first.');

        return $queryResult->toPaginationInfo();
    }

    // ── LiveActions: sorting / pagination ─────────────────────────────────────

    #[LiveAction]
    public function sort(#[LiveArg] string $column): void
    {
        if (!$this->isSortableColumn($column)) {
            return;
        }

        if ($column === $this->sortBy) {
            $this->sortDirection = match ($this->sortDirection) {
                self::SORT_ASC => self::SORT_DESC,
                default        => self::SORT_ASC,
            };
        }
        $this->sortBy = $column;
        $this->page = 1;
        unset($this->cache['queryResult']);
    }

    #[LiveAction]
    public function nextPage(): void
    {
        if ($this->page < $this->getPaginationInfo()->getTotalPages()) {
            ++$this->page;
            unset($this->cache['queryResult']);
        }
    }

    #[LiveAction]
    public function previousPage(): void
    {
        if ($this->page > 1) {
            --$this->page;
            unset($this->cache['queryResult']);
        }
    }

    #[LiveAction]
    public function goToPage(#[LiveArg] int $page): void
    {
        $this->page = max(1, min($page, $this->getPaginationInfo()->getTotalPages()));
        unset($this->cache['queryResult']);
    }

    // ── LiveListeners ──────────────────────────────────────────────────────────

    #[LiveListener('filter:updated')]
    public function onFilterUpdated(#[LiveArg] string $column, #[LiveArg] mixed $value): void
    {
        $this->columnFilters[$column] = $value;
        $this->page = 1;
        unset($this->cache['queryResult']);
    }

    public function onColumnFiltersUpdated(): void
    {
        $this->page = 1;
        unset($this->cache['queryResult']);
    }

    /**
     * Listens for 'admin:action:completed' emitted by batch action components
     * (DeleteButton, ArchiveButton, or any custom BatchActionComponentInterface).
     *
     * Removes the affected IDs from the current selection (rather than clearing
     * all selected IDs) so that rows not touched by the action remain selected.
     * Invalidates the query cache to refresh the visible list.
     *
     * @param array<int|string> $affectedIds IDs mutated by the batch action
     */
    #[LiveListener('admin:action:completed')]
    public function onActionCompleted(#[LiveArg] array $affectedIds = []): void
    {
        if (!empty($affectedIds)) {
            $this->selectedIds = array_values(
                array_diff($this->selectedIds, array_map('strval', $affectedIds))
            );
        }
        unset($this->cache['queryResult']);
    }

    // ── LiveActions: selection ────────────────────────────────────────────────

    #[LiveAction]
    public function selectAll(): void
    {
        $newIds = array_map(
            'strval',
            $this->batchService->getEntityIds($this->getEntities(), $this->getDataSource())
        );
        $this->selectedIds = array_values(array_unique(array_merge($this->selectedIds, $newIds)));
    }

    #[LiveAction]
    public function deselectAll(): void
    {
        $this->selectedIds = [];
    }

    // ── LiveActions: inline row editing ───────────────────────────────────────

    public function canEditRow(): bool
    {
        return $this->permissionService->canInlineEdit($this->entityClass, $this->entityShortClass);
    }

    /**
     * This is a UX gate only — the security boundary for every inline-edit
     * save is AdminEditabilityResolver::canEdit(), consulted independently by
     * each field component regardless of $editingRowId (see
     * docs/OBJECT_AUTHORIZATION.md#inline-editing). This check just stops a
     * row the user has no object-level access to from visually entering an
     * edit state with nothing actually editable in it, and fails with a clear
     * AccessDeniedException at the point of intent rather than a silently
     * inert UI.
     *
     * Falls back to canEditRow()-only behaviour when $id doesn't resolve to
     * an entity, matching this method's pre-existing tolerance of an
     * unresolvable id — it has never validated $id against the current query.
     */
    #[LiveAction]
    public function editRow(#[LiveArg] int|string $id): void
    {
        if (!$this->canEditRow()) {
            throw new AccessDeniedException('Access denied for inline editing.');
        }

        $entity = $this->getDataSource()->find($id);
        if ($entity !== null && !$this->objectAuthChecker->isGranted(AdminEntityVoter::ADMIN_EDIT, $entity)) {
            throw new AccessDeniedException('Access denied for inline editing.');
        }

        $this->editingRowId = EntityId::fromRequest($id);
    }

    public function isRowEditing(object $entity): bool
    {
        // Writable LiveProp typed mixed: the client may send anything
        $editingRowId = EntityId::normalize($this->editingRowId);
        if ($editingRowId === null) {
            return false;
        }

        if (!method_exists($entity, 'getId')) {
            return false;
        }

        return (string) EntityId::normalize($entity->getId()) === (string) $editingRowId;
    }

    // ── Column / filter helpers ────────────────────────────────────────────────

    /** @return array<string, array<string, mixed>> */
    public function getFilterMetadata(): array
    {
        return $this->cache['filterMetadata'] ??= $this->columnService->getPermittedFilters(
            $this->getDataSource(),
            $this->entityClass,
        );
    }

    /** @return array<int|string, string> */
    public function getColumns(): array
    {
        return $this->cache['columns'] ??= $this->columnService->getPermittedColumns(
            $this->getDataSource(),
            $this->entityClass,
        );
    }

    public function supportsColumnVisibility(): bool
    {
        return $this->getDataSource()->supportsAction('column_visibility');
    }

    /** @return array<int|string, string> */
    public function getVisibleColumns(): array
    {
        $allColumns = $this->getColumns();

        if ($this->supportsColumnVisibility() && empty($this->hiddenColumns) && !isset($this->cache['visibilityLoaded'])) {
            $this->hiddenColumns = $this->loadHiddenColumns();
            $this->cache['visibilityLoaded'] = true;
        }

        if (empty($this->hiddenColumns)) {
            return $allColumns;
        }

        return array_values(array_filter(
            $allColumns,
            fn (string $col): bool => !in_array($col, $this->hiddenColumns, true)
        ));
    }

    /** @return list<string|ColumnGroup> */
    public function getColumnSlots(): array
    {
        if (isset($this->cache['columnSlots'])) {
            return $this->cache['columnSlots'];
        }

        $visibleColumns = $this->getVisibleColumns();
        $allSlots = $this->getDataSource()->getColumnGroups();

        $result = [];
        foreach ($allSlots as $slot) {
            if (is_string($slot)) {
                if (in_array($slot, $visibleColumns, true)) {
                    $result[] = $slot;
                }
            } else {
                $visibleSubColumns = array_filter(
                    $slot->columns,
                    fn (ColumnMetadata $col): bool => in_array($col->name, $visibleColumns, true)
                );

                if (count($visibleSubColumns) > 0) {
                    $result[] = new ColumnGroup(
                        id: $slot->id,
                        label: $slot->label,
                        columns: $visibleSubColumns,
                        subLabels: $slot->subLabels,
                        header: $slot->header,
                    );
                }
            }
        }

        return $this->cache['columnSlots'] = $result;
    }

    public function isColumnGroup(string|ColumnGroup $slot): bool
    {
        return $slot instanceof ColumnGroup;
    }

    #[LiveAction]
    public function toggleColumnVisibility(#[LiveArg] string $column): void
    {
        if (in_array($column, $this->hiddenColumns, true)) {
            $this->hiddenColumns = array_values(array_diff($this->hiddenColumns, [$column]));
        } else {
            $this->hiddenColumns[] = $column;
        }

        $this->saveHiddenColumns($this->hiddenColumns);
        unset($this->cache['queryResult'], $this->cache['columnSlots']);
    }

    #[PostHydrate]
    public function loadColumnVisibility(): void
    {
        if ($this->supportsColumnVisibility() && empty($this->hiddenColumns)) {
            $this->hiddenColumns = $this->loadHiddenColumns();
        }
        $this->cache['visibilityLoaded'] = true;
    }

    protected function getPreferencesStorage(): AdminPreferencesStorageInterface
    {
        return $this->preferencesStorage;
    }

    protected function getListIdentifier(): string
    {
        return $this->dataSourceId ?? $this->entityShortClass;
    }

    public function getEntityValue(object $entity, string $field): mixed
    {
        return $this->getDataSource()->getItemValue($entity, $field);
    }

    public function getEntityId(object $entity): string|int
    {
        return $this->getDataSource()->getItemId($entity);
    }

    private function isSortableColumn(string $column): bool
    {
        $columns = $this->getDataSource()->getColumns();

        if (!isset($columns[$column])) {
            return false;
        }

        return $columns[$column]->sortable;
    }
}
