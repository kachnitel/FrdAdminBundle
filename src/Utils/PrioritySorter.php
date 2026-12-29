<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Utils;

use Kachnitel\AdminBundle\BatchAction\BatchActionProviderInterface;
use Kachnitel\AdminBundle\RowAction\RowActionProviderInterface;

/**
 * Orders action providers by getPriority() ascending (lower = processed first).
 *
 * Shared by RowActionRegistry and BatchActionRegistry; each registry keeps its own
 * memoization. usort() is stable on PHP 8+, so providers with equal priority keep
 * their registration order.
 *
 * @internal
 */
final class PrioritySorter
{
    /**
     * @template T of RowActionProviderInterface|BatchActionProviderInterface
     * @param iterable<T> $providers
     * @return list<T>
     */
    public static function byPriority(iterable $providers): array
    {
        /** @phpstan-ignore arrayValues.list */
        $sorted = array_values(iterator_to_array($providers, false));
        usort($sorted, static fn ($a, $b): int => $a->getPriority() <=> $b->getPriority());

        return $sorted;
    }
}
