<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Runtime;

use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Service\AdminFormTypeResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\AdminBundle\Twig\Runtime\ActionAccessibilityChecker;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormRegistryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[PHPUnit\CoversClass(ActionAccessibilityChecker::class)]
#[PHPUnit\UsesClass(AdminFormTypeResolver::class)]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class ActionAccessibilityCheckerTest extends TestCase
{
    /** @var AuthorizationCheckerInterface&MockObject */
    private AuthorizationCheckerInterface $authChecker;

    /** @var EntityDiscoveryService&MockObject */
    private EntityDiscoveryService $entityDiscovery;

    /** @var FormRegistryInterface&MockObject */
    private FormRegistryInterface $formRegistry;

    private ActionAccessibilityChecker $checker;

    protected function setUp(): void
    {
        $this->authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->entityDiscovery = $this->createMock(EntityDiscoveryService::class);
        $this->formRegistry = $this->createMock(FormRegistryInterface::class);

        $formTypeResolver = new AdminFormTypeResolver(
            $this->entityDiscovery,
            $this->formRegistry,
            'App\\Form\\',
            'FormType',
            'App\\Entity\\',
        );

        $this->checker = new ActionAccessibilityChecker(
            authChecker: $this->authChecker,
            entityDiscovery: $this->entityDiscovery,
            formRegistry: $this->formRegistry,
            formTypeResolver: $formTypeResolver,
        );
    }

    // ── isActionAccessible: route check ───────────────────────────────────────

    #[PHPUnit\Test]
    public function returnsFalseWhenRouteDoesNotExist(): void
    {
        $this->assertFalse(
            $this->checker->isActionAccessible('Product', 'show', routeExists: false)
        );
    }

    // ── isActionAccessible: voter check ──────────────────────────────────────

    #[PHPUnit\Test]
    public function returnsFalseWhenVoterDeniesAccess(): void
    {
        $this->authChecker->expects($this->once())->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_SHOW, 'Product')
            ->willReturn(false);

        $this->assertFalse(
            $this->checker->isActionAccessible('Product', 'show', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('action-disabling')]
    public function returnsFalseForNewActionWhenVoterDeniesDisabledAction(): void
    {
        $this->authChecker->expects($this->once())->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_NEW, 'StockMovement')
            ->willReturn(false);

        $this->assertFalse(
            $this->checker->isActionAccessible('StockMovement', 'new', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function returnsTrueWhenVoterGrantsAndNoFormRequired(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);

        $this->assertTrue(
            $this->checker->isActionAccessible('Product', 'show', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function returnsTrueWithNullAuthCheckerGrantsEveryone(): void
    {
        $checker = new ActionAccessibilityChecker(
            authChecker: null,
            entityDiscovery: $this->entityDiscovery,
            formRegistry: $this->formRegistry,
            formTypeResolver: new AdminFormTypeResolver(
                $this->entityDiscovery,
                $this->formRegistry,
                'App\\Form\\',
                'FormType',
                'App\\Entity\\',
            ),
        );

        $this->assertTrue(
            $checker->isActionAccessible('Product', 'show', routeExists: true)
        );
    }

    // ── isActionAccessible: form check for new/edit ───────────────────────────

    #[PHPUnit\Test]
    public function returnsFalseForNewActionWhenFormTypeMissing(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);
        $this->formRegistry->expects($this->once())->method('hasType')->with('App\\Form\\ProductFormType')->willReturn(false);

        $this->assertFalse(
            $this->checker->isActionAccessible('Product', 'new', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function returnsFalseForEditActionWhenFormTypeMissing(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);
        $this->formRegistry->method('hasType')->willReturn(false);

        $this->assertFalse(
            $this->checker->isActionAccessible('Product', 'edit', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function returnsTrueForNewActionWhenFormTypeExists(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);
        $this->formRegistry->expects($this->once())->method('hasType')->with('App\\Form\\ProductFormType')->willReturn(true);

        $this->assertTrue(
            $this->checker->isActionAccessible('Product', 'new', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function showActionDoesNotRequireFormType(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        // formRegistry should NOT be called for show/delete/index
        $this->formRegistry->expects($this->never())->method('hasType');

        $this->assertTrue(
            $this->checker->isActionAccessible('Product', 'show', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function deleteActionDoesNotRequireFormType(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->formRegistry->expects($this->never())->method('hasType');

        $this->assertTrue(
            $this->checker->isActionAccessible('Product', 'delete', routeExists: true)
        );
    }

    // ── voter attribute mapping ───────────────────────────────────────────────

    #[PHPUnit\Test]
    public function indexActionUsesAdminIndexVoterAttribute(): void
    {
        $this->authChecker->expects($this->once())
            ->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_INDEX, 'Product')
            ->willReturn(true);

        $this->checker->isActionAccessible('Product', 'index', routeExists: true);
    }

    #[PHPUnit\Test]
    public function editActionUsesAdminEditVoterAttribute(): void
    {
        $this->authChecker->expects($this->once())
            ->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_EDIT, 'Product')
            ->willReturn(true);
        $this->entityDiscovery->method('resolveEntityClass')->willReturn(null);
        $this->formRegistry->method('hasType')->willReturn(true);

        $this->checker->isActionAccessible('Product', 'edit', routeExists: true);
    }

    #[PHPUnit\Test]
    public function archiveActionUsesAdminArchiveVoterAttribute(): void
    {
        $this->authChecker->expects($this->once())
            ->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_ARCHIVE, 'Product')
            ->willReturn(true);

        $this->checker->isActionAccessible('Product', 'archive', routeExists: true);
    }

    #[PHPUnit\Test]
    public function unarchiveActionUsesAdminArchiveVoterAttribute(): void
    {
        $this->authChecker->expects($this->once())
            ->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_ARCHIVE, 'Product')
            ->willReturn(true);

        $this->checker->isActionAccessible('Product', 'unarchive', routeExists: true);
    }

    // ── custom formType from Admin attribute ──────────────────────────────────

    #[PHPUnit\Test]
    public function usesCustomFormTypeFromAdminAttributeWhenAvailable(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);

        $adminAttr = $this->createMock(\Kachnitel\AdminBundle\Attribute\Admin::class);
        $adminAttr->method('getFormType')->willReturn('App\\Form\\CustomProductFormType');

        $this->entityDiscovery->method('resolveEntityClass')->willReturn('App\\Entity\\Product');
        $this->entityDiscovery->method('getAdminAttribute')->willReturn($adminAttr);

        $this->formRegistry->expects($this->once())
            ->method('hasType')
            ->with('App\\Form\\CustomProductFormType')
            ->willReturn(true);

        $this->assertTrue(
            $this->checker->isActionAccessible('Product', 'edit', routeExists: true)
        );
    }

    // ── null formRegistry ─────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function returnsTrueForNewActionWhenFormRegistryIsNull(): void
    {
        $checker = new ActionAccessibilityChecker(
            authChecker: null,
            entityDiscovery: null,
            formRegistry: null,
        );

        $this->assertTrue(
            $checker->isActionAccessible('Product', 'new', routeExists: true)
        );
    }

    #[PHPUnit\Test]
    public function actionWithoutAVoterAttributeIsNotRestricted(): void
    {
        $this->authChecker->expects($this->never())->method('isGranted');

        $this->assertTrue($this->checker->isActionAccessible('Product', 'export', routeExists: true));
    }

    #[PHPUnit\Test]
    public function formActionIsHiddenWhenThereIsNoFormTypeResolver(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $checker = new ActionAccessibilityChecker(
            authChecker: $this->authChecker,
            entityDiscovery: $this->entityDiscovery,
            formRegistry: $this->formRegistry,
        );

        $this->assertFalse($checker->isActionAccessible('Product', 'new', routeExists: true));
    }

    #[PHPUnit\Test]
    public function formActionIsHiddenWhenTheFormTypeCannotBeResolved(): void
    {
        $this->authChecker->method('isGranted')->willReturn(true);
        $resolver = $this->createStub(AdminFormTypeResolver::class);
        $resolver->method('isAvailable')->willThrowException(new \RuntimeException('broken'));
        $checker = new ActionAccessibilityChecker(
            authChecker: $this->authChecker,
            entityDiscovery: $this->entityDiscovery,
            formRegistry: $this->formRegistry,
            formTypeResolver: $resolver,
        );

        $this->assertFalse($checker->isActionAccessible('Product', 'edit', routeExists: true));
    }
}
