<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\BatchAction;

use Kachnitel\AdminBundle\Utils\PrioritySorter;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Collects batch actions from all providers and resolves the final action list.
 *
 * Actions from all providers that support the entity class are merged and sorted
 * by priority (lower = earlier).
 *
 * @internal
 */
class BatchActionRegistry
{
    /** @var list<BatchActionProviderInterface>|null */
    private ?array $sortedProviders = null;

    /** @var array<string, array<BatchAction>> */
    private array $cache = [];

    /**
     * @param iterable<BatchActionProviderInterface> $providers
     */
    public function __construct(
        #[AutowireIterator(BatchActionProviderInterface::class)]
        private readonly iterable $providers,
    ) {}

    /**
     * Get all batch actions for the given entity class, sorted by priority.
     *
     * @param class-string $entityClass
     * @return array<BatchAction>
     */
    public function getActions(string $entityClass): array
    {
        if (isset($this->cache[$entityClass])) {
            return $this->cache[$entityClass];
        }

        $actions = [];

        foreach ($this->getSortedProviders() as $provider) {
            if (!$provider->supports($entityClass)) {
                continue;
            }

            foreach ($provider->getActions($entityClass) as $action) {
                $actions[] = $action;
            }
        }

        usort($actions, fn (BatchAction $a, BatchAction $b): int => $a->priority <=> $b->priority);

        $this->cache[$entityClass] = $actions;
        return $actions;
    }

    /**
     * Clear the cached action lists. Useful in tests.
     */
    public function clearCache(): void
    {
        $this->cache = [];
        $this->sortedProviders = null;
    }

    /**
     * @return list<BatchActionProviderInterface>
     */
    private function getSortedProviders(): array
    {
        return $this->sortedProviders ??= PrioritySorter::byPriority($this->providers);
    }
}
