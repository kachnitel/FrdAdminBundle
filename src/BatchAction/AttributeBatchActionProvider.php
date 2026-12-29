<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\BatchAction;

use Kachnitel\AdminBundle\Attribute\AdminAction;
use Kachnitel\AdminBundle\Service\AbstractAttributeActionProvider;
use Kachnitel\AdminBundle\ValueObject\BatchAction;

/**
 * Provides batch actions declared via #[AdminAction] attributes on entity classes.
 *
 * Only reads actions with `actionType` set to `AdminAction::ACTION_TYPE_BATCH`
 * or `AdminAction::ACTION_TYPE_BOTH`.
 *
 * @extends AbstractAttributeActionProvider<BatchAction>
 *
 * @internal
 */
class AttributeBatchActionProvider extends AbstractAttributeActionProvider implements BatchActionProviderInterface
{
    protected function accepts(AdminAction $action): bool
    {
        return $action->actionType === AdminAction::ACTION_TYPE_BATCH
            || $action->actionType === AdminAction::ACTION_TYPE_BOTH;
    }

    protected function map(AdminAction $action): BatchAction
    {
        return $this->mapper->toBatchAction($action);
    }
}
