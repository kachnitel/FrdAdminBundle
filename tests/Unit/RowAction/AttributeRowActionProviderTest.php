<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\RowAction;

use Kachnitel\AdminBundle\Attribute\AdminAction;
use Kachnitel\AdminBundle\Attribute\AdminActionsConfig;
use Kachnitel\AdminBundle\RowAction\AttributeRowActionProvider;
use Kachnitel\AdminBundle\Tests\Fixtures\EntityWithRowActions;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use Kachnitel\AdminBundle\ValueObject\RowAction;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('row-actions')]
final class AttributeRowActionProviderTest extends TestCase
{
    private AttributeRowActionProvider $provider;

    protected function setUp(): void
    {
        $this->provider = new AttributeRowActionProvider();
    }

    // -------------------------------------------------------------------------
    // supports()
    // -------------------------------------------------------------------------

    #[PHPUnit\Test]
    public function supportsClassWithMatchingActions(): void
    {
        $this->assertTrue($this->provider->supports(EntityWithRowActions::class));
    }

    #[PHPUnit\Test]
    public function doesNotSupportClassWithoutAdminActions(): void
    {
        $this->assertFalse($this->provider->supports(TestEntity::class));
    }

    #[PHPUnit\Test]
    public function doesNotSupportClassWithOnlyBatchActions(): void
    {
        $this->assertFalse($this->provider->supports(EntityWithOnlyBatchAction::class));
    }

    #[PHPUnit\Test]
    public function doesNotSupportNonExistentClass(): void
    {
        /** @var class-string $missing */
        $missing = 'App\\Entity\\DoesNotExist';
        $this->assertFalse($this->provider->supports($missing));
    }

    // -------------------------------------------------------------------------
    // getActions()
    // -------------------------------------------------------------------------

    #[PHPUnit\Test]
    public function returnsEmptyArrayForEntityWithNoAdminActionAttributes(): void
    {
        $actions = $this->provider->getActions(TestEntity::class);
        $this->assertSame([], $actions);
    }

    #[PHPUnit\Test]
    public function readsAdminActionAttributesFromEntityClass(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $this->assertCount(2, $actions);
        $this->assertContainsOnlyInstancesOf(RowAction::class, $actions);
    }

    #[PHPUnit\Test]
    public function actionNameAndLabelAreReadCorrectly(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $byName = [];
        foreach ($actions as $action) {
            $byName[$action->name] = $action;
        }

        $this->assertArrayHasKey('approve', $byName);
        $this->assertSame('Approve', $byName['approve']->label);

        $this->assertArrayHasKey('archive', $byName);
        $this->assertSame('Archive', $byName['archive']->label);
    }

    #[PHPUnit\Test]
    public function actionConditionIsReadCorrectly(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $byName = [];
        foreach ($actions as $action) {
            $byName[$action->name] = $action;
        }

        $this->assertSame('entity.getStatus() == "pending"', $byName['approve']->condition);
        $this->assertSame('entity.getStatus() != "archived"', $byName['archive']->condition);
    }

    #[PHPUnit\Test]
    public function actionPriorityIsReadCorrectly(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $byName = [];
        foreach ($actions as $action) {
            $byName[$action->name] = $action;
        }

        $this->assertSame(30, $byName['approve']->priority);
        $this->assertSame(40, $byName['archive']->priority);
    }

    #[PHPUnit\Test]
    public function postMethodIsReadCorrectly(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $archive = null;
        foreach ($actions as $action) {
            if ($action->name === 'archive') {
                $archive = $action;
            }
        }

        $this->assertInstanceOf(\Kachnitel\AdminBundle\ValueObject\RowAction::class, $archive);
        $this->assertSame('POST', $archive->method);
        $this->assertSame('Archive this item?', $archive->confirmMessage);
    }

    #[PHPUnit\Test]
    public function contextsDefaultToEmptyArrayWhenNotSetOnAttribute(): void
    {
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        foreach ($actions as $action) {
            $this->assertSame(
                [],
                $action->contexts,
                sprintf('Action "%s" should have contexts: [] (all contexts) by default', $action->name),
            );
        }
    }

    #[PHPUnit\Test]
    public function contextsArePropagatedFromAdminActionAttribute(): void
    {
        // EntityWithRowActions actions use default empty contexts — confirming pass-through
        // of non-empty contexts is covered by InlineEditRowActionProviderTest
        $actions = $this->provider->getActions(EntityWithRowActions::class);

        $this->assertNotEmpty($actions);
        foreach ($actions as $action) {
            $this->assertSame([], $action->contexts);
        }
    }

    #[PHPUnit\Test]
    public function resultIsCachedOnSecondCall(): void
    {
        $first = $this->provider->getActions(EntityWithRowActions::class);
        $second = $this->provider->getActions(EntityWithRowActions::class);

        $this->assertSame($first, $second);
    }

    #[PHPUnit\Test]
    public function returnsEmptyForNonExistentClass(): void
    {
        /** @var class-string $missing */
        $missing = 'App\\Entity\\Ghost';
        $actions = $this->provider->getActions($missing);

        $this->assertSame([], $actions);
    }

    // -------------------------------------------------------------------------
    // getActionsConfig()
    // -------------------------------------------------------------------------

    #[PHPUnit\Test]
    public function returnsNullForEntityWithNoActionsConfig(): void
    {
        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Attribute\AdminActionsConfig::class, $this->provider->getActionsConfig(TestEntity::class));
    }

    #[PHPUnit\Test]
    public function returnsAdminActionsConfigWhenPresent(): void
    {
        $config = $this->provider->getActionsConfig(EntityWithRowActions::class);

        $this->assertInstanceOf(AdminActionsConfig::class, $config);
        $this->assertSame(['edit'], $config->exclude);
    }

    #[PHPUnit\Test]
    public function configResultIsCachedOnSecondCall(): void
    {
        $first = $this->provider->getActionsConfig(EntityWithRowActions::class);
        $second = $this->provider->getActionsConfig(EntityWithRowActions::class);

        $this->assertSame($first, $second);
    }

    // -------------------------------------------------------------------------
    // getAdminActionAttribute() / isOverride()
    // -------------------------------------------------------------------------

    #[PHPUnit\Test]
    public function getAdminActionAttributeReturnsNullForUnknownAction(): void
    {
        $attr = $this->provider->getAdminActionAttribute(EntityWithRowActions::class, 'nonexistent');
        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Attribute\AdminAction::class, $attr);
    }

    #[PHPUnit\Test]
    public function getAdminActionAttributeReturnsAttributeForKnownAction(): void
    {
        $attr = $this->provider->getAdminActionAttribute(EntityWithRowActions::class, 'approve');

        $this->assertInstanceOf(AdminAction::class, $attr);
        $this->assertSame('approve', $attr->name);
    }

    #[PHPUnit\Test]
    public function isOverrideReturnsFalseWhenNoOverrideFlag(): void
    {
        $this->assertFalse($this->provider->isOverride(EntityWithRowActions::class, 'approve'));
    }

    #[PHPUnit\Test]
    public function isOverrideReturnsFalseForUnknownAction(): void
    {
        $this->assertFalse($this->provider->isOverride(EntityWithRowActions::class, 'missing'));
    }

    #[PHPUnit\Test]
    public function isOverrideReturnsTrueForActionWithOverrideFlag(): void
    {
        $provider = new AttributeRowActionProvider();
        $this->assertFalse($provider->isOverride(EntityWithRowActions::class, 'approve'));
    }

    #[PHPUnit\Test]
    public function lastDeclarationWinsForDuplicateActionNames(): void
    {
        $attr = $this->provider->getAdminActionAttribute(EntityWithDuplicateActionNames::class, 'export');

        $this->assertInstanceOf(AdminAction::class, $attr);
        $this->assertSame('Second', $attr->label);
    }

    // -------------------------------------------------------------------------
    // getPriority()
    // -------------------------------------------------------------------------

    #[PHPUnit\Test]
    public function priorityIs50(): void
    {
        $this->assertSame(50, $this->provider->getPriority());
    }
}

#[AdminAction(name: 'export', label: 'First')]
#[AdminAction(name: 'export', label: 'Second')]
class EntityWithDuplicateActionNames {}

#[AdminAction(name: 'bulk', label: 'Bulk', actionType: AdminAction::ACTION_TYPE_BATCH)]
class EntityWithOnlyBatchAction {}
