<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Runtime;

use Kachnitel\AdminBundle\BatchAction\BatchActionRegistry;
use Kachnitel\AdminBundle\Tests\Fixtures\BasicAdminEntity;
use Kachnitel\AdminBundle\Twig\Runtime\BatchActionRuntime;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[PHPUnit\CoversClass(BatchActionRuntime::class)]
#[PHPUnit\UsesMethod(BatchAction::class, '__construct')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getClassName')]
#[PHPUnit\Group('batch-action-runtime')]
#[PHPUnit\Group('short-class-name')]
final class BatchActionRuntimeTest extends TestCase
{
    /** @var BatchActionRegistry&Stub */
    private BatchActionRegistry $registry;

    private AuthorizationCheckerInterface $authChecker;

    protected function setUp(): void
    {
        $this->registry = $this->createStub(BatchActionRegistry::class);
        $this->authChecker = $this->createStub(AuthorizationCheckerInterface::class);
    }

    /**
     * @return AuthorizationCheckerInterface&MockObject
     */
    private function mockAuthChecker(): AuthorizationCheckerInterface
    {
        return $this->authChecker = $this->createMock(AuthorizationCheckerInterface::class);
    }

    /**
     * @param list<BatchAction> $actions
     */
    private function runtimeWith(array $actions, bool $withAuthChecker = true): BatchActionRuntime
    {
        $this->registry->method('getActions')->willReturn($actions);

        return new BatchActionRuntime($this->registry, $withAuthChecker ? $this->authChecker : null);
    }

    #[PHPUnit\Test]
    public function returnsAllActionsWhenNoAuthCheckerIsAvailable(): void
    {
        $action = new BatchAction(name: 'archive', label: 'Archive', voterAttribute: 'ADMIN_ARCHIVE');

        $runtime = $this->runtimeWith([$action], withAuthChecker: false);

        $this->assertSame([$action], $runtime->getVisibleBatchActions(BasicAdminEntity::class));
    }

    #[PHPUnit\Test]
    public function voterAttributeIsCheckedAgainstEntityShortName(): void
    {
        $action = new BatchAction(name: 'archive', label: 'Archive', voterAttribute: 'ADMIN_ARCHIVE');

        $this->mockAuthChecker()
            ->expects($this->once())
            ->method('isGranted')
            ->with('ADMIN_ARCHIVE', 'BasicAdminEntity')
            ->willReturn(true);

        $runtime = $this->runtimeWith([$action]);

        $this->assertSame([$action], $runtime->getVisibleBatchActions(BasicAdminEntity::class));
    }

    #[PHPUnit\Test]
    public function voterAttributeShortNameIgnoresLeadingBackslash(): void
    {
        $action = new BatchAction(name: 'archive', label: 'Archive', voterAttribute: 'ADMIN_ARCHIVE');

        $this->mockAuthChecker()
            ->expects($this->once())
            ->method('isGranted')
            ->with('ADMIN_ARCHIVE', 'BasicAdminEntity')
            ->willReturn(true);

        $runtime = $this->runtimeWith([$action]);

        $this->assertSame([$action], $runtime->getVisibleBatchActions('\\' . BasicAdminEntity::class));
    }

    #[PHPUnit\Test]
    public function actionIsHiddenWhenVoterDeniesAccess(): void
    {
        $action = new BatchAction(name: 'archive', label: 'Archive', voterAttribute: 'ADMIN_ARCHIVE');

        $this->mockAuthChecker()
            ->expects($this->once())
            ->method('isGranted')
            ->with('ADMIN_ARCHIVE', 'BasicAdminEntity')
            ->willReturn(false);

        $runtime = $this->runtimeWith([$action]);

        $this->assertSame([], $runtime->getVisibleBatchActions(BasicAdminEntity::class));
    }

    #[PHPUnit\Test]
    public function actionIsHiddenWhenRolePermissionIsDenied(): void
    {
        $action = new BatchAction(name: 'purge', label: 'Purge', permission: 'ROLE_ADMIN');

        $this->mockAuthChecker()
            ->expects($this->once())
            ->method('isGranted')
            ->with('ROLE_ADMIN')
            ->willReturn(false);

        $runtime = $this->runtimeWith([$action]);

        $this->assertSame([], $runtime->getVisibleBatchActions(BasicAdminEntity::class));
    }

    #[PHPUnit\Test]
    public function actionWithoutPermissionOrVoterAttributeIsAlwaysVisible(): void
    {
        $action = new BatchAction(name: 'export', label: 'Export');

        $this->mockAuthChecker()->expects($this->never())->method('isGranted');

        $runtime = $this->runtimeWith([$action]);

        $this->assertSame([$action], $runtime->getVisibleBatchActions(BasicAdminEntity::class));
    }
}
