<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\BatchAction\BatchActionRegistry;
use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\EntityListBatchService;
use Kachnitel\AdminBundle\Service\EntityListPermissionService;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[PHPUnit\Group('entity-list')]
#[PHPUnit\Group('batch')]
#[PHPUnit\Group('object-authorization')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class EntityListBatchServiceTest extends TestCase
{
    /** @var EntityListPermissionService&MockObject */
    private EntityListPermissionService $permissionService;

    /** @var ObjectAuthorizationChecker&MockObject */
    private ObjectAuthorizationChecker $objectAuthChecker;

    private EntityListBatchService $service;

    protected function setUp(): void
    {
        $this->permissionService = $this->createMock(EntityListPermissionService::class);
        // List access is granted here; the denial test builds its own mock.
        $this->permissionService->method('canViewList')->willReturn(true);

        // Permissive by default so every pre-existing test in this class —
        // none of which care about object-level authorization — keeps
        // passing unchanged. Tests that DO care override this per-test.
        $this->objectAuthChecker = $this->createMock(ObjectAuthorizationChecker::class);
        $this->objectAuthChecker->method('isGranted')->willReturn(true);

        $this->service = new EntityListBatchService(
            $this->permissionService,
            $this->objectAuthChecker,
            $this->createStub(BatchActionRegistry::class),
        );
    }

    #[PHPUnit\Test]
    public function batchDeleteThrowsWhenSourceDeclaresNoDeleteAction(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);
        $dataSource = $this->createMock(BatchActionDataSourceInterface::class);
        $dataSource->method('getBatchActions')->willReturn([new BatchAction(name: 'sync', label: 'Sync')]);
        $dataSource->expects($this->never())->method('executeBatchAction');

        $this->expectException(AccessDeniedException::class);

        $this->service->batchDelete([1], $dataSource, '', 'x');
    }

    #[PHPUnit\Test]
    public function deleteEntryAloneEnablesBatchDelete(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);
        $dataSource = $this->source();
        $dataSource->expects($this->never())->method('supportsAction');
        $dataSource->expects($this->once())->method('executeBatchAction')->willReturn([1]);

        $this->assertSame([1], $this->service->batchDelete([1], $dataSource, '', 'x'));
    }

    #[PHPUnit\Test]
    public function batchDeleteThrowsExceptionWhenPermissionDenied(): void
    {
        $this->permissionService->expects($this->once())->method('canBatchDelete')->willReturn(false);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);

        $this->expectException(AccessDeniedException::class);

        $this->service->batchDelete([1], $this->source(), '', 'x');
    }

    #[PHPUnit\Test]
    public function deleteActionOwnRequirementsAreEnforced(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(false);

        $this->assertSame([], $this->service->getAvailableActions($this->source(), '', 'x'));
    }

    #[PHPUnit\Test]
    public function deleteWithoutVoterAttributeStillChecksEachRow(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);
        $objectAuthChecker = $this->createStub(ObjectAuthorizationChecker::class);
        $objectAuthChecker->method('isGranted')->willReturnCallback(
            static fn (string $attribute, \stdClass $item): bool => $attribute !== AdminEntityVoter::ADMIN_DELETE || $item->id !== 2,
        );
        $dataSource = $this->createMock(BatchActionDataSourceInterface::class);
        $dataSource->method('getBatchActions')->willReturn([new BatchAction(name: 'delete', label: 'Delete')]);
        $dataSource->method('find')->willReturnCallback(static fn (int|string $id): object => (object) ['id' => $id]);
        $dataSource->expects($this->once())->method('executeBatchAction')
            ->with('delete', $this->callback(static fn (array $items): bool => array_keys($items) === [1]))
            ->willReturn([1]);

        $service = new EntityListBatchService(
            $this->permissionService,
            $objectAuthChecker,
            $this->createStub(BatchActionRegistry::class),
        );

        $this->assertSame([1], $service->batchDelete([1, 2], $dataSource, '', 'x'));
    }

    #[PHPUnit\Test]
    public function batchDeleteThrowsForSourceWithoutInterface(): void
    {
        $dataSource = $this->createStub(DataSourceInterface::class);
        $dataSource->method('supportsAction')->willReturn(true);
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);

        $this->expectException(AccessDeniedException::class);

        $this->service->batchDelete([1], $dataSource, '', 'x');
    }

    #[PHPUnit\Test]
    public function batchDeletePassesOnlyAuthorizedRowsAndReturnsAffectedIds(): void
    {
        $objectAuthChecker = $this->createStub(ObjectAuthorizationChecker::class);
        $objectAuthChecker->method('isGranted')->willReturnCallback(
            static fn (string $attribute, \stdClass $item): bool => $item->id !== 3,
        );
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);

        $dataSource = $this->source();
        $dataSource->expects($this->once())->method('executeBatchAction')
            ->with('delete', $this->callback(static fn (array $items): bool => array_keys($items) === [1, 2]))
            ->willReturn([1]);

        $service = new EntityListBatchService(
            $this->permissionService,
            $objectAuthChecker,
            $this->createStub(BatchActionRegistry::class),
        );

        $this->assertSame([1], $service->batchDelete([1, 2, 3], $dataSource, '', 'x'));
    }

    #[PHPUnit\Test]
    public function undeclaredActionIsRejected(): void
    {
        $dataSource = $this->source();
        $dataSource->expects($this->never())->method('executeBatchAction');

        $this->expectException(AccessDeniedException::class);

        $this->service->executeBatchAction('drop-table', [1], $dataSource, '', 'x');
    }

    #[PHPUnit\Test]
    public function batchDeleteDoesNothingWithEmptyIds(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);

        $dataSource = $this->source();
        $dataSource->expects($this->never())->method('find');
        $dataSource->expects($this->never())->method('executeBatchAction');

        $this->assertSame([], $this->service->batchDelete([], $dataSource, 'App\\Entity\\TestEntity', 'TestEntity'));
    }

    #[PHPUnit\Test]
    public function batchDeleteSkipsMissingIdsAndUnreportedIds(): void
    {
        $this->permissionService->method('canBatchDelete')->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);

        $dataSource = $this->source();
        $dataSource->expects($this->once())->method('executeBatchAction')
            ->with('delete', $this->callback(static fn (array $items): bool => array_keys($items) === [1]))
            ->willReturn([1, 999]);

        $this->assertSame(
            [1],
            $this->service->batchDelete([1, 999], $dataSource, 'App\\Entity\\TestEntity', 'TestEntity'),
        );
    }

    #[PHPUnit\Test]
    public function actionWithoutOwnRequirementsIsRejectedWhenListAccessDenied(): void
    {
        $permissionService = $this->createMock(EntityListPermissionService::class);
        $permissionService->expects($this->once())->method('canViewList')->with('audit')->willReturn(false);
        $permissionService->method('canRunBatchAction')->willReturn(true);

        $dataSource = $this->createMock(BatchActionDataSourceInterface::class);
        $dataSource->method('getIdentifier')->willReturn('audit');
        $dataSource->method('getBatchActions')->willReturn([new BatchAction(name: 'sync', label: 'Sync')]);
        $dataSource->expects($this->never())->method('find');
        $dataSource->expects($this->never())->method('executeBatchAction');

        $service = new EntityListBatchService(
            $permissionService,
            $this->objectAuthChecker,
            $this->createStub(BatchActionRegistry::class),
        );

        $this->expectException(AccessDeniedException::class);

        $service->executeBatchAction('sync', [1], $dataSource, '', 'x');
    }

    #[PHPUnit\Test]
    public function providerActionsAreHiddenWhenBatchActionsAreDisabled(): void
    {
        $this->permissionService->expects($this->once())->method('isBatchActionsDisabled')
            ->with(TestEntity::class)
            ->willReturn(true);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);
        $registry = $this->createMock(BatchActionRegistry::class);
        $registry->expects($this->never())->method('getActions');

        $service = new EntityListBatchService($this->permissionService, $this->objectAuthChecker, $registry);

        $this->assertSame([], $service->getProviderActions(TestEntity::class));
    }

    #[PHPUnit\Test]
    public function providerActionsAreReturnedUnlessBatchActionsAreDisabled(): void
    {
        $action = new BatchAction(name: 'publish', label: 'Publish');
        $this->permissionService->method('isBatchActionsDisabled')->willReturn(false);
        $this->permissionService->method('canRunBatchAction')->willReturn(true);
        $registry = $this->createStub(BatchActionRegistry::class);
        $registry->method('getActions')->willReturn([$action]);

        $service = new EntityListBatchService($this->permissionService, $this->objectAuthChecker, $registry);

        $this->assertSame([$action], $service->getProviderActions(TestEntity::class));
    }

    #[PHPUnit\Test]
    public function getEntityIdsHandlesIntegerStringAndEmptyInput(): void
    {
        $integerEntity = new class {
            public int $id = 42;
        };
        $stringEntity = new class {
            public string $id = 'uuid-123';
        };

        $dataSource = $this->createMock(DataSourceInterface::class);
        $dataSource->method('getItemId')->willReturnCallback(
            static function (object $entity): int|string {
                if (!property_exists($entity, 'id')) {
                    throw new \LogicException('Test entity has no id.');
                }
                $id = $entity->id;
                if (!is_int($id) && !is_string($id)) {
                    throw new \LogicException('Test entity id must be int or string.');
                }
                return $id;
            },
        );

        $this->assertSame([42, 'uuid-123'], $this->service->getEntityIds(
            [$integerEntity, $stringEntity],
            $dataSource,
        ));
        $this->assertSame([], $this->service->getEntityIds([], $dataSource));
    }

    private function source(): BatchActionDataSourceInterface&MockObject
    {
        $dataSource = $this->createMock(BatchActionDataSourceInterface::class);
        $dataSource->method('getBatchActions')->willReturn([
            new BatchAction(name: 'delete', label: 'Delete', voterAttribute: AdminEntityVoter::ADMIN_DELETE),
        ]);
        $dataSource->method('find')->willReturnCallback(
            static fn (int|string $id): ?object => $id === 999 ? null : (object) ['id' => $id],
        );

        return $dataSource;
    }
}
