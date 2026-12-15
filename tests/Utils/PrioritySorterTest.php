<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Utils;

use Kachnitel\AdminBundle\BatchAction\BatchActionProviderInterface;
use Kachnitel\AdminBundle\RowAction\RowActionProviderInterface;
use Kachnitel\AdminBundle\Utils\PrioritySorter;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(PrioritySorter::class)]
#[PHPUnit\Group('action-registry')]
final class PrioritySorterTest extends TestCase
{
    #[PHPUnit\Test]
    public function sortsAscendingByPriority(): void
    {
        $high = $this->rowProvider(50);
        $low = $this->rowProvider(0);
        $mid = $this->rowProvider(15);

        $this->assertSame([$low, $mid, $high], PrioritySorter::byPriority([$high, $low, $mid]));
    }

    #[PHPUnit\Test]
    public function equalPrioritiesKeepRegistrationOrder(): void
    {
        $first = $this->rowProvider(10);
        $second = $this->rowProvider(10);
        $third = $this->rowProvider(10);

        $this->assertSame([$first, $second, $third], PrioritySorter::byPriority([$first, $second, $third]));
    }

    #[PHPUnit\Test]
    public function acceptsGeneratorsAndReindexesKeys(): void
    {
        $a = $this->batchProvider(2);
        $b = $this->batchProvider(1);
        $generator = (static function () use ($a, $b) {
            yield 'x' => $a;
            yield 'x' => $b; // duplicate key: must not collapse
        })();

        $this->assertSame([$b, $a], PrioritySorter::byPriority($generator));
    }

    #[PHPUnit\Test]
    public function emptyInputYieldsEmptyList(): void
    {
        $this->assertSame([], PrioritySorter::byPriority([]));
    }

    private function rowProvider(int $priority): RowActionProviderInterface
    {
        return new class ($priority) implements RowActionProviderInterface {
            public function __construct(private readonly int $priority) {}

            public function supports(string $entityClass): bool
            {
                return true;
            }

            public function getActions(string $entityClass): array
            {
                return [];
            }

            public function getPriority(): int
            {
                return $this->priority;
            }
        };
    }

    private function batchProvider(int $priority): BatchActionProviderInterface
    {
        return new class ($priority) implements BatchActionProviderInterface {
            public function __construct(private readonly int $priority) {}

            public function supports(string $entityClass): bool
            {
                return true;
            }

            public function getActions(string $entityClass): array
            {
                return [];
            }

            public function getPriority(): int
            {
                return $this->priority;
            }
        };
    }
}
