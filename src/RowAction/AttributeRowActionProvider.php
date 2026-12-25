<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\RowAction;

use Kachnitel\AdminBundle\Attribute\AdminAction;
use Kachnitel\AdminBundle\Attribute\AdminActionsConfig;
use Kachnitel\AdminBundle\Service\AbstractAttributeActionProvider;
use Kachnitel\AdminBundle\ValueObject\RowAction;

/**
 * Provides row actions declared via #[AdminAction] attributes on entity classes.
 *
 * Only reads actions whose `actionType` is ACTION_TYPE_ROW or ACTION_TYPE_BOTH.
 * Batch-only actions (ACTION_TYPE_BATCH) are handled by AttributeBatchActionProvider.
 *
 * @extends AbstractAttributeActionProvider<RowAction>
 */
class AttributeRowActionProvider extends AbstractAttributeActionProvider implements RowActionProviderInterface
{
    /** @var array<string, AdminActionsConfig|null> */
    private array $configCache = [];

    protected function accepts(AdminAction $action): bool
    {
        // Batch-only actions are handled by AttributeBatchActionProvider
        return $action->actionType !== AdminAction::ACTION_TYPE_BATCH;
    }

    protected function map(AdminAction $action): RowAction
    {
        return $this->mapper->toRowAction($action);
    }

    /**
     * Get the #[AdminActionsConfig] attribute for an entity class, or null if absent.
     *
     * @param class-string $entityClass
     */
    public function getActionsConfig(string $entityClass): ?AdminActionsConfig
    {
        if (array_key_exists($entityClass, $this->configCache)) {
            return $this->configCache[$entityClass];
        }

        $config = null;

        try {
            $reflectionClass = new \ReflectionClass($entityClass);
            $attributes = $reflectionClass->getAttributes(AdminActionsConfig::class);

            if (!empty($attributes)) {
                /** @var AdminActionsConfig $config */
                $config = $attributes[0]->newInstance();
            }
        } catch (\ReflectionException) {
            // Class not found
        }

        $this->configCache[$entityClass] = $config;
        return $config;
    }

    /**
     * Get the raw #[AdminAction] attribute instance for a specific action name, or null if absent.
     *
     * @param class-string $entityClass
     */
    public function getAdminActionAttribute(string $entityClass, string $actionName): ?AdminAction
    {
        // Reversed: the last declaration wins when a name is repeated
        foreach (array_reverse($this->getAdminActions($entityClass)) as $adminAction) {
            if ($adminAction->name === $actionName) {
                return $adminAction;
            }
        }

        return null;
    }

    /**
     * Whether the #[AdminAction] for the given entity+action name has override: true.
     *
     * @param class-string $entityClass
     */
    public function isOverride(string $entityClass, string $actionName): bool
    {
        $adminAction = $this->getAdminActionAttribute($entityClass, $actionName);
        return $adminAction !== null && $adminAction->override;
    }
}
