<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Tests\Unit\Support\ListQueryServiceFactory;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Service\GlobalSearch;
use Kachnitel\AdminBundle\Service\LikeExpressionBuilder;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(EntityListQueryService::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\UsesClass(ColumnPathQuery::class)]
#[PHPUnit\UsesClass(ColumnPathResolver::class)]
#[PHPUnit\UsesMethod(SearchableFields::class, '__construct')]
#[PHPUnit\UsesMethod(GlobalSearch::class, '__construct')]
#[PHPUnit\UsesClass(LikeExpressionBuilder::class)]
#[PHPUnit\Group('entity-list')]
#[PHPUnit\Group('repository-method')]
final class EntityListQueryServiceRepositoryMethodTest extends TestCase
{
    #[PHPUnit\Test]
    public function buildQueryThrowsWhenTheRepositoryMethodDoesNotExist(): void
    {
        $service = $this->makeService($this->makeRepository($this->createStub(QueryBuilder::class)));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('doesNotExist');

        $service->buildQuery(\stdClass::class, 'doesNotExist', '', [], [], 'id', 'ASC');
    }

    #[PHPUnit\Test]
    public function buildQueryUsesTheRepositoryMethodAsTheBaseQuery(): void
    {
        $repository = $this->makeRepository($this->createStub(QueryBuilder::class), true);
        $service = $this->makeService($repository);

        $service->buildQuery(\stdClass::class, 'createVisibleQueryBuilder', '', [], [], 'id', 'ASC');

        $this->assertSame(1, $repository->visibleCalls);
        $this->assertSame(0, $repository->defaultCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryUsesTheDefaultQueryBuilderWithoutARepositoryMethod(): void
    {
        $repository = $this->makeRepository($this->createStub(QueryBuilder::class));
        $service = $this->makeService($repository);

        $service->buildQuery(\stdClass::class, null, '', [], [], 'id', 'ASC');

        $this->assertSame(0, $repository->visibleCalls);
        $this->assertSame(1, $repository->defaultCalls);
    }

    /** @param EntityRepository<object> $repository*/
    private function makeService(EntityRepository $repository): EntityListQueryService
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $permissions = $this->createStub(ColumnPermissionService::class);
        $permissions->method('canPerformAction')->willReturn(true);

        return ListQueryServiceFactory::create($em, $permissions);
    }

    /**
     * @return EntityRepository<object>&object{
     *     visibleCalls: int,
     *     defaultCalls: int,
     * }
     */
    private function makeRepository(QueryBuilder $qb, bool $withVisibleMethod = false): EntityRepository
    {
        $em = $this->createStub(EntityManagerInterface::class);

        if ($withVisibleMethod) {
            return new class($em, $qb) extends EntityRepository {
                public int $visibleCalls = 0;
                public int $defaultCalls = 0;

                public function __construct(EntityManagerInterface $em, private readonly QueryBuilder $queryBuilder)
                {
                    parent::__construct($em, new ClassMetadata(\stdClass::class));
                }

                public function createVisibleQueryBuilder(): QueryBuilder
                {
                    ++$this->visibleCalls;

                    return $this->queryBuilder;
                }

                public function createQueryBuilder(string $alias, ?string $indexBy = null): QueryBuilder
                {
                    ++$this->defaultCalls;

                    return $this->queryBuilder;
                }
            };
        }

        return new class($em, $qb) extends EntityRepository {
            public int $visibleCalls = 0;
            public int $defaultCalls = 0;

            public function __construct(EntityManagerInterface $em, private readonly QueryBuilder $queryBuilder)
            {
                parent::__construct($em, new ClassMetadata(\stdClass::class));
            }

            public function createQueryBuilder(string $alias, ?string $indexBy = null): QueryBuilder
            {
                ++$this->defaultCalls;

                return $this->queryBuilder;
            }
        };
    }
}
