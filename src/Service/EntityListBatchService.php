<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
use Kachnitel\AdminBundle\BatchAction\BatchActionRegistry;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Security\SkipsUnauthorizedEntitiesTrait;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Handles batch operations for entity lists.
 *
 * @internal
 */
class EntityListBatchService
{
    use SkipsUnauthorizedEntitiesTrait;

    public function __construct(
        private EntityListPermissionService $permissionService,
        private ObjectAuthorizationChecker $objectAuthChecker,
        private BatchActionRegistry $batchActionRegistry,
    ) {}

    /**
     * @param array<int|string> $selectedIds
     * @return array<int|string> IDs actually removed
     * @throws AccessDeniedException
     */
    public function batchDelete(
        array $selectedIds,
        DataSourceInterface $dataSource,
        string $entityClass,
        string $entityShortClass,
    ): array {
        return $this->executeBatchAction('delete', $selectedIds, $dataSource, $entityClass, $entityShortClass);
    }

    /**
     * Run a data source action on the selected items that exist and that the user may act on.
     *
     * @param array<int|string> $selectedIds
     * @return array<int|string> IDs actually affected
     * @throws AccessDeniedException
     */
    public function executeBatchAction(
        string $name,
        array $selectedIds,
        DataSourceInterface $dataSource,
        string $entityClass,
        string $entityShortClass,
    ): array {
        $batchDataSource = $this->assertBatchDataSource($dataSource);
        $this->assertListAccess($batchDataSource);
        $action = $this->findAvailableAction($name, $batchDataSource, $entityClass, $entityShortClass);
        $items = $this->resolveAuthorizedItems($action, $selectedIds, $batchDataSource);

        if ($items === []) {
            return [];
        }

        // Never report an ID the source was not given
        return array_values(array_intersect(array_keys($items), $batchDataSource->executeBatchAction($name, $items)));
    }

    private function assertBatchDataSource(DataSourceInterface $dataSource): BatchActionDataSourceInterface
    {
        if (!$dataSource instanceof BatchActionDataSourceInterface) {
            throw new AccessDeniedException('Data source does not support batch actions.');
        }

        return $dataSource;
    }

    /** The button's own request does not pass through the list's access check. */
    private function assertListAccess(BatchActionDataSourceInterface $dataSource): void
    {
        $identifier = $dataSource->getIdentifier();

        if (!$this->permissionService->canViewList($identifier)) {
            throw new AccessDeniedException(sprintf('Access denied to view %s.', $identifier));
        }
    }

    private function findAvailableAction(
        string $name,
        BatchActionDataSourceInterface $dataSource,
        string $entityClass,
        string $entityShortClass,
    ): BatchAction {
        foreach ($this->getAvailableActions($dataSource, $entityClass, $entityShortClass) as $action) {
            if ($action->name === $name) {
                return $action;
            }
        }

        throw new AccessDeniedException(sprintf('Batch action "%s" is not available.', $name));
    }

    /**
     * @param array<int|string> $selectedIds
     * @return array<int|string, object>
     */
    private function resolveAuthorizedItems(
        BatchAction $action,
        array $selectedIds,
        BatchActionDataSourceInterface $dataSource,
    ): array {
        $items = [];
        foreach ($selectedIds as $id) {
            $item = $dataSource->find($id);
            if ($item !== null) {
                $items[$id] = $item;
            }
        }

        // Deleting always needs per-item ADMIN_DELETE, whatever the source declared
        if ($action->name === 'delete') {
            $items = $this->filterAuthorizedEntities($this->objectAuthChecker, AdminEntityVoter::ADMIN_DELETE, $items);
            if ($action->voterAttribute === AdminEntityVoter::ADMIN_DELETE) {
                return $items;
            }
        }

        if ($action->voterAttribute === null) {
            return $items;
        }

        return $this->filterAuthorizedEntities($this->objectAuthChecker, $action->voterAttribute, $items);
    }

    /**
     * The data source's actions that the current user may run.
     *
     * @return list<BatchAction>
     */
    public function getAvailableActions(
        DataSourceInterface $dataSource,
        string $entityClass,
        string $entityShortClass,
    ): array {
        if (!$dataSource instanceof BatchActionDataSourceInterface) {
            return [];
        }

        $identifier = $dataSource->getIdentifier();
        $subject = $entityClass !== '' ? $entityShortClass : $identifier;
        $actions = array_values(array_filter(
            $dataSource->getBatchActions(),
            fn (BatchAction $action): bool => ($action->name !== 'delete'
                    || $this->permissionService->canBatchDelete($entityClass, $entityShortClass, $identifier))
                && $this->permissionService->canRunBatchAction($action, $subject),
        ));

        usort($actions, static fn (BatchAction $a, BatchAction $b): int => $a->priority <=> $b->priority);

        return $actions;
    }

    /**
     * The provider actions visible to the current user for an entity.
     * Empty if the entity has #[Admin(enableBatchActions: false)]; unset does not hide them.
     *
     * @return list<BatchAction>
     */
    public function getProviderActions(string $entityClass): array
    {
        if ($entityClass === '') {
            return [];
        }

        if (!class_exists($entityClass)) {
            throw new \InvalidArgumentException(sprintf('Entity class "%s" does not exist.', $entityClass));
        }

        if ($this->permissionService->isBatchActionsDisabled($entityClass)) {
            return [];
        }

        $subject = ObjectHelper::getClassName($entityClass);

        return array_values(array_filter(
            $this->batchActionRegistry->getActions($entityClass),
            fn (BatchAction $action): bool => $this->permissionService->canRunBatchAction($action, $subject),
        ));
    }

    /**
     * Get entity IDs from a list of entities.
     *
     * @param array<object> $entities
     * @return array<int|string>
     */
    public function getEntityIds(
        array $entities,
        DataSourceInterface $dataSource,
    ): array {
        return array_map(fn(object $entity): string|int => $dataSource->getItemId($entity), $entities);
    }
}
