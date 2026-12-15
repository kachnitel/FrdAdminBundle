<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Security;

use Doctrine\ORM\EntityRepository;
use Kachnitel\AdminBundle\Security\ResolvesEntitiesByIdsTrait;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversTrait(ResolvesEntitiesByIdsTrait::class)]
#[PHPUnit\Group('batch-actions')]
final class ResolvesEntitiesByIdsTraitTest extends TestCase
{
    #[PHPUnit\Test]
    public function resolvesEntitiesKeyedByTheirSelectedId(): void
    {
        $a = new \stdClass();
        $b = new \stdClass();

        $result = $this->resolve($this->repository([1 => $a, 'x-2' => $b]), [1, 'x-2']);

        $this->assertSame([1 => $a, 'x-2' => $b], $result);
    }

    #[PHPUnit\Test]
    public function dropsIdsThatDoNotResolveToAnEntity(): void
    {
        $a = new \stdClass();

        $result = $this->resolve($this->repository([1 => $a]), [1, 2, 3]);

        $this->assertSame([1 => $a], $result);
    }

    #[PHPUnit\Test]
    public function emptySelectionResolvesToNothingWithoutQuerying(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->never())->method('find');

        $this->assertSame([], $this->resolve($repository, []));
    }

    /**
     * @param array<int|string, object> $known
     * @return EntityRepository<object>&Stub
     */
    private function repository(array $known): EntityRepository
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('find')->willReturnCallback(
            static fn (int|string $id): ?object => $known[$id] ?? null,
        );

        return $repository;
    }

    /**
     * @param EntityRepository<object> $repository
     * @param array<int|string> $ids
     * @return array<int|string, object>
     */
    private function resolve(EntityRepository $repository, array $ids): array
    {
        $subject = new class {
            use ResolvesEntitiesByIdsTrait;

            /**
             * @param EntityRepository<object> $repository
             * @param array<int|string> $ids
             * @return array<int|string, object>
             */
            public function run(EntityRepository $repository, array $ids): array
            {
                return $this->resolveByIds($repository, $ids);
            }
        };

        return $subject->run($repository, $ids);
    }
}
