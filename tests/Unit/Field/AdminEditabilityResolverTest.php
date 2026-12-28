<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Field;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminColumn;
use Kachnitel\AdminBundle\Editability\AdminColumnEditabilityConditionEvaluator;
use Kachnitel\AdminBundle\Editability\AdminColumnEditableEvaluator;
use Kachnitel\AdminBundle\Field\AdminEditabilityResolver;
use Kachnitel\AdminBundle\RowAction\RowActionExpressionLanguage;
use Kachnitel\AdminBundle\RowAction\RowActionConditionInterface;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Twig\Runtime\AdminEntityInfoRuntime;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Doctrine\Persistence\Proxy;
use Kachnitel\AdminBundle\Attribute\ColumnPermission;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\ExpressionLanguage;

#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\UsesClass(AdminColumn::class)]
#[PHPUnit\UsesClass(RowActionExpressionLanguage::class)]
#[PHPUnit\UsesClass(AdminColumnEditableEvaluator::class)]
#[PHPUnit\UsesClass(ObjectHelper::class)]
#[PHPUnit\UsesClass(ColumnPermission::class)]
#[PHPUnit\UsesClass(ColumnPermissionService::class)]
#[PHPUnit\UsesClass(PropertyReflection::class)]
#[PHPUnit\CoversClass(AdminEditabilityResolver::class)]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAdminAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAdminColumnAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getColumnPermissionAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getPropertyAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'resolveRealClass')]
#[PHPUnit\Group('inline-edit')]
#[PHPUnit\Group('object-authorization')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class AdminEditabilityResolverTest extends TestCase
{
    /** @var AuthorizationCheckerInterface&MockObject */
    private AuthorizationCheckerInterface $authChecker;

    /** @var PropertyAccessorInterface&MockObject */
    private PropertyAccessorInterface $propertyAccessor;

    /** @var ObjectAuthorizationChecker&MockObject */
    private ObjectAuthorizationChecker $objectAuthChecker;

    /** @var ColumnPermissionService|(ColumnPermissionService&MockObject) */
    private ColumnPermissionService $columnPermissions;

    /** @var AdminColumnEditabilityConditionEvaluator&MockObject */
    private AdminColumnEditabilityConditionEvaluator $conditionEvaluator;

    /** @var AdminEntityInfoRuntime&MockObject */
    private AdminEntityInfoRuntime $entityInfo;

    private AdminEditabilityResolver $resolver;

    protected function setUp(): void
    {
        $this->authChecker      = $this->createMock(AuthorizationCheckerInterface::class);
        $this->propertyAccessor = $this->createMock(PropertyAccessorInterface::class);
        $this->conditionEvaluator = $this->createMock(AdminColumnEditabilityConditionEvaluator::class);

        // Permissive by default so every pre-existing test below — none of which
        // are about object-level authorization — is unaffected. Tests that ARE
        // about it call stubObjectAuthGranted()/expectObjectAuthNeverCalled(),
        // which each install a fresh mock (rather than layering a further
        // expectation on this one) and rebuild $this->resolver against it.
        $this->objectAuthChecker = $this->createMock(ObjectAuthorizationChecker::class);
        $this->objectAuthChecker->method('isGranted')->willReturn(true);
        $this->columnPermissions = $this->createMock(ColumnPermissionService::class);
        $this->columnPermissions->method('canShowAndEdit')->willReturn(true);

        // Every property is inline-editable by type unless a test says otherwise.
        $this->entityInfo = $this->createMock(AdminEntityInfoRuntime::class);
        $this->entityInfo->method('getFieldComponentName')->willReturn('K:Entity:Field:String');

        $this->resolver = $this->buildResolver();
    }

    private function buildResolver(): AdminEditabilityResolver
    {
        return new AdminEditabilityResolver(
            new AdminColumnEditableEvaluator(
                new RowActionExpressionLanguage(new ExpressionLanguage()),
                $this->conditionEvaluator,
                $this->authChecker,
            ),
            $this->authChecker,
            $this->propertyAccessor,
            $this->objectAuthChecker,
            $this->columnPermissions,
            $this->entityInfo,
        );
    }

    private function stubVoterGranted(bool $granted = true): void
    {
        $this->authChecker
            ->method('isGranted')
            ->willReturn($granted);
    }

    private function stubObjectAuthGranted(bool $granted): void
    {
        $this->objectAuthChecker = $this->createMock(ObjectAuthorizationChecker::class);
        $this->objectAuthChecker->method('isGranted')->willReturn($granted);
        $this->resolver = $this->buildResolver();
    }

    private function expectObjectAuthNeverCalled(): void
    {
        $this->objectAuthChecker = $this->createMock(ObjectAuthorizationChecker::class);
        $this->objectAuthChecker->expects($this->never())->method('isGranted');
        $this->resolver = $this->buildResolver();
    }

    private function stubWritable(bool $writable = true): void
    {
        $this->propertyAccessor
            ->method('isWritable')
            ->willReturn($writable);
    }

    /** An entity whose $title is opted in to inline editing on both levels. */
    private function makeEntity(): object
    {
        return new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: true)]
            public string $title = '';
        };
    }

    // ── editable: false short-circuits everything ──────────────────────────────

    #[PHPUnit\Test]
    public function editableFalseReturnsFalseRegardlessOfEverythingElse(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: false)]
            public string $title = '';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        // Voter and writable should never be consulted
        $this->authChecker->expects($this->never())->method('isGranted');
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    // ── editable: true bypasses entity default, still needs voter + writable ──

    #[PHPUnit\Test]
    public function editableTrueReturnsTrueWhenVoterGrantedAndWritable(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: true)]
            public string $title = '';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->assertTrue(
            $this->resolver->canEdit($entity, 'title'),
            'editable:true should bypass entity default and allow editing when voter+writable pass.'
        );
    }

    #[PHPUnit\Test]
    public function editableTrueReturnsFalseWhenPropertyHasNoSetter(): void
    {
        $this->stubVoterGranted(true);
        $this->stubWritable(false); // ← No setter

        $this->assertFalse(
            $this->resolver->canEdit($this->makeEntity(), 'title'),
            'editable:true must still be blocked when the property has no setter.'
        );
    }

    #[PHPUnit\Test]
    public function editableTrueReturnsFalseWhenVoterDenies(): void
    {
        $this->stubVoterGranted(false); // ← Voter denies
        $this->stubWritable(true);

        $this->assertFalse(
            $this->resolver->canEdit($this->makeEntity(), 'title'),
            'editable:true must still be blocked when the ADMIN_EDIT voter denies.'
        );
    }

    // ── editable: null inherits entity-level setting ──────────────────────────

    #[PHPUnit\Test]
    public function nullEditableWithEntityInlineEditTrueAllowsEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: null)]
            public string $title = '';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function nullEditableWithEntityInlineEditFalseBlocksEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: null)]
            public string $title = '';
        };


        // Voter and writable are not reached when the entity default is off
        $this->authChecker->expects($this->never())->method('isGranted');
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function noAdminColumnAttrWithEntityInlineEditFalseBlocksEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            public string $title = '';
        };


        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function noAdminColumnAttrWithEntityInlineEditTrueAndVoterGrantedAllows(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            public string $title = '';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function noAdminAttributeOnEntityBlocksEditing(): void
    {
        $entity = new class {
            public string $title = '';
        };


        $this->authChecker->expects($this->never())->method('isGranted');
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function showOnlyAndEditPermissionsAreBothRequiredForInlineEditing(): void
    {
        $entity = $this->makeEntity();
        $this->columnPermissions = $this->createMock(ColumnPermissionService::class);
        $this->resolver = $this->buildResolver();
        $this->columnPermissions->expects($this->once())
            ->method('canShowAndEdit')
            ->with($entity::class, 'title')
            ->willReturn(false);
        $this->authChecker->expects($this->never())->method('isGranted');

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function showOnlyColumnPermissionBlocksInlineEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: true)]
            #[ColumnPermission([AdminEntityVoter::ADMIN_SHOW => 'ROLE_HR'])]
            public string $ssn = '';
        };

        $this->authChecker->method('isGranted')->willReturnCallback(
            static fn (string $attribute): bool => $attribute === AdminEntityVoter::ADMIN_EDIT,
        );
        $this->columnPermissions = new ColumnPermissionService($this->authChecker);
        $this->resolver = $this->buildResolver();
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'ssn'));
    }

    #[PHPUnit\Test]
    public function proxyEntityUsesItsRealClassForColumnPermissionChecks(): void
    {
        $this->stubVoterGranted(true);
        $this->stubWritable(true);
        $proxy = new AdminEditabilityProxyEntity();

        $this->columnPermissions = $this->createMock(ColumnPermissionService::class);
        $this->resolver = $this->buildResolver();
        $this->columnPermissions->expects($this->once())
            ->method('canShowAndEdit')
            ->with(AdminEditabilityBaseEntity::class, 'title')
            ->willReturn(true);

        $this->assertTrue($this->resolver->canEdit($proxy, 'title'));
    }

    // ── editable: expression ──────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function expressionTrueAllowsEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: 'entity.status == "draft"')]
            public string $status = 'draft';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'status'));
    }

    #[PHPUnit\Test]
    public function expressionFalseBlocksEditing(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: 'entity.getStatus() == "draft"')]
            public string $status = 'published';

            public function getStatus(): string
            {
                return $this->status;
            }
        };


        // When expression is false, voter and writable must not be consulted
        $this->authChecker->expects($this->never())->method('isGranted');
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'status'));
    }

    #[PHPUnit\Test]
    public function diConditionTrueAllowsEditing(): void
    {
        $tuple  = [TestEditabilityCondition::class, 'canEdit'];
        $entity = new class {
            #[AdminColumn(editable: [TestEditabilityCondition::class, 'canEdit'])]
            public string $title = '';
        };

        $this->stubVoterGranted(true);
        $this->stubWritable(true);
        $this->conditionEvaluator->expects($this->once())
            ->method('evaluate')
            ->with($tuple, $entity)
            ->willReturn(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function diConditionFalseBlocksEditingBeforeVoterAndWritableChecks(): void
    {
        $tuple  = [TestEditabilityCondition::class, 'canEdit'];
        $entity = new class {
            #[AdminColumn(editable: [TestEditabilityCondition::class, 'canEdit'])]
            public string $title = '';
        };

        $this->conditionEvaluator->expects($this->once())
            ->method('evaluate')
            ->with($tuple, $entity)
            ->willReturn(false);
        $this->authChecker->expects($this->never())->method('isGranted');
        $this->propertyAccessor->expects($this->never())->method('isWritable');

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function expressionWithIsGrantedAllowsWhenRoleGranted(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: 'is_granted("ROLE_EDITOR")')]
            public string $title = 'Hello';
        };


        // canEdit makes TWO isGranted calls:
        //   1. Expression language: is_granted("ROLE_EDITOR")   → must be true
        //   2. Voter check:         isGranted('ADMIN_EDIT', ...) → must be true
        $this->authChecker
            ->method('isGranted')
            ->willReturnCallback(function (string $attr): bool {
                return in_array($attr, ['ROLE_EDITOR', 'ADMIN_EDIT'], true);
            });

        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function expressionWithIsGrantedBlocksWhenRoleMissing(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: 'is_granted("ROLE_EDITOR")')]
            public string $title = 'Hello';
        };


        // Expression is_granted("ROLE_EDITOR") returns false → isEligibleByAttribute is false
        // → canEdit returns early, voter is never reached
        $this->authChecker->method('isGranted')->willReturn(false);

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    public function expressionCombinedPropertyAndRoleAllowsWhenBothPass(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: 'entity.status == "draft" && is_granted("ROLE_EDITOR")')]
            public string $status = 'draft';
        };


        // Both expression's is_granted("ROLE_EDITOR") AND the voter's ADMIN_EDIT check need true
        $this->authChecker
            ->method('isGranted')
            ->willReturnCallback(fn (string $attr): bool => in_array($attr, ['ROLE_EDITOR', 'ADMIN_EDIT'], true));

        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'status'));
    }

    #[PHPUnit\Test]
    public function expressionCombinedBlocksWhenPropertyConditionFails(): void
    {
        $entity = new #[Admin(enableInlineEdit: false)] class {
            #[AdminColumn(editable: 'entity.getStatus() == "draft" && is_granted("ROLE_EDITOR")')]
            public string $status = 'published';

            public function getStatus(): string
            {
                return $this->status;
            }
        };


        $this->authChecker->method('isGranted')->willReturn(true);

        $this->assertFalse($this->resolver->canEdit($entity, 'status'));
    }

    #[PHPUnit\Test]
    public function invalidExpressionReturnsFalse(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: 'entity.nonExistentProp == true')]
            public string $title = '';
        };


        // Expression fails silently — should not throw, should return false
        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    // ── Voter is checked with correct entity short class ──────────────────────

    #[PHPUnit\Test]
    public function voterIsCalledWithAdminEditAttributeAndShortClassName(): void
    {
        $entity = new #[Admin(enableInlineEdit: true)] class {
            #[AdminColumn(editable: true)]
            public string $title = '';
        };
        $shortClass = (new \ReflectionClass($entity))->getShortName();

        $this->stubWritable(true);

        $this->authChecker
            ->expects($this->atLeastOnce())
            ->method('isGranted')
            ->with('ADMIN_EDIT', $shortClass)
            ->willReturn(true);

        $this->resolver->canEdit($entity, 'title');
    }

    // ── Object-level authorization (ObjectAuthorizationChecker) ────────────────

    #[PHPUnit\Test]
    public function objectAuthorizationDenialBlocksEditingEvenWhenEverythingElsePasses(): void
    {
        $this->stubVoterGranted(true);
        $this->stubWritable(true);
        $this->stubObjectAuthGranted(false);

        $this->assertFalse(
            $this->resolver->canEdit($this->makeEntity(), 'title'),
            'Object-level authorization denial must block editing even when the '
            . 'attribute eligibility, class-level voter, and writability all pass.',
        );
    }

    #[PHPUnit\Test]
    public function objectAuthorizationIsNotConsultedWhenClassLevelVoterDenies(): void
    {
        $this->stubVoterGranted(false); // class-level voter denies first

        $this->expectObjectAuthNeverCalled();

        $this->assertFalse($this->resolver->canEdit($this->makeEntity(), 'title'));
    }

    #[PHPUnit\Test]
    public function objectAuthorizationGrantedStillRequiresWritability(): void
    {
        $this->stubVoterGranted(true);
        $this->stubObjectAuthGranted(true);
        $this->stubWritable(false); // ← no setter

        $this->assertFalse(
            $this->resolver->canEdit($this->makeEntity(), 'title'),
            'An object-level grant must not bypass the property-writability check.',
        );
    }

    #[PHPUnit\Test]
    public function objectAuthCheckerIsCalledWithAdminEditAttributeAndTheExactEntityInstance(): void
    {
        $entity = $this->makeEntity();

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->objectAuthChecker = $this->createMock(ObjectAuthorizationChecker::class);
        $this->objectAuthChecker
            ->expects($this->once())
            ->method('isGranted')
            ->with(AdminEntityVoter::ADMIN_EDIT, $this->identicalTo($entity))
            ->willReturn(true);
        $this->resolver = $this->buildResolver();

        $this->resolver->canEdit($entity, 'title');
    }

    // ── Field type support (single source of truth with the ✎ trigger) ────────

    #[PHPUnit\Test]
    #[PHPUnit\Group('inline-edit-unsupported-types')]
    public function canEditReturnsFalseWhenNoInlineFieldComponentExistsForProperty(): void
    {
        $entity = new AdminEditabilityBaseEntity();

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->entityInfo = $this->createMock(AdminEntityInfoRuntime::class);
        $this->entityInfo
            ->expects($this->once())
            ->method('getFieldComponentName')
            ->with($this->identicalTo($entity), 'title')
            ->willReturn(null);
        $this->resolver = $this->buildResolver();

        $this->assertFalse($this->resolver->canEdit($entity, 'title'));
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('inline-edit-unsupported-types')]
    public function canEditStaysTrueWhenInlineFieldComponentExists(): void
    {
        $entity = new AdminEditabilityBaseEntity();

        $this->stubVoterGranted(true);
        $this->stubWritable(true);

        $this->assertTrue($this->resolver->canEdit($entity, 'title'));
    }
}

class AdminEditabilityBaseEntity
{
    #[AdminColumn(editable: true)]
    public string $title = '';
}

/** @implements Proxy<object> */
class AdminEditabilityProxyEntity extends AdminEditabilityBaseEntity implements Proxy
{
    public function __load(): void {}

    public function __isInitialized(): bool
    {
        return true;
    }
}

class TestEditabilityCondition implements RowActionConditionInterface
{
    public function canEdit(object $entity): bool
    {
        return true;
    }
}
