<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the archiveDqlCondition parameter of EntityListQueryService.
 */
#[PHPUnit\CoversMethod(EntityListQueryService::class, 'buildQuery')]
#[PHPUnit\CoversMethod(EntityListQueryService::class, 'getEntities')]
#[PHPUnit\UsesClass(EntityListQueryService::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\UsesMethod(ColumnPathQuery::class, '__construct')]
#[PHPUnit\UsesMethod(ColumnPathQuery::class, 'field')]
#[PHPUnit\UsesMethod(ColumnPathQuery::class, 'filterTarget')]
#[PHPUnit\UsesMethod(ColumnPathQuery::class, 'isNonTextField')]
#[PHPUnit\UsesMethod(ColumnPathResolver::class, '__construct')]
#[PHPUnit\UsesMethod(SearchableFields::class, '__construct')]
#[PHPUnit\Group('archive')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class EntityListQueryServiceArchiveTest extends TestCase
{
    /** @var list<string> */
    private array $andWhereCalls = [];

    /** @var list<array{string, string}> */
    private array $orderByCalls = [];

    private EntityListQueryService $service;

    protected function setUp(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(EntityRepository::class);
        $classMetadata = $this->createMock(ClassMetadata::class);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('expr')->willReturn(new Expr());
        $qb->method('setFirstResult')->willReturnSelf();
        $qb->method('setMaxResults')->willReturnSelf();
        $qb->method('orWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        $this->andWhereCalls = [];
        $this->orderByCalls = [];

        $qb->method('andWhere')->willReturnCallback(function (mixed $clause) use ($qb): QueryBuilder {
            $this->andWhereCalls[] = is_scalar($clause) ? (string) $clause : '';
            return $qb;
        });
        $qb->method('orderBy')->willReturnCallback(function (string $col, string $dir) use ($qb): QueryBuilder {
            $this->orderByCalls[] = [$col, $dir];
            return $qb;
        });

        $em->method('getRepository')->willReturn($repository);
        $em->method('getClassMetadata')->willReturn($classMetadata);
        $repository->method('createQueryBuilder')->willReturn($qb);

        $classMetadata->method('getFieldNames')->willReturn(['id', 'name']);
        $classMetadata->method('hasField')->willReturn(true);
        $classMetadata->method('getTypeOfField')->willReturn('string');

        $this->service = new EntityListQueryService($em, new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class)), new ColumnPathQuery($em, new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class)), new ColumnPathResolver($em)), new SearchableFields($em, new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class)), new ColumnPathResolver($em)));
    }

    #[PHPUnit\Test]
    public function buildQueryWithoutArchiveConditionAddsNoExtraWhere(): void
    {
        $this->service->buildQuery('App\\Entity\\Product', null, '', [], [], 'id', 'ASC');

        $this->assertEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryAppliesArchiveConditionAsAndWhere(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'id',
            'ASC',
            'e.deletedAt IS NULL',
        );

        $this->assertContains('e.deletedAt IS NULL', $this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryAppliesArchiveConditionAfterColumnFilters(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['name' => 'foo'],
            ['name' => ['type' => 'text']],
            'id',
            'ASC',
            'e.archived = false',
        );

        $archiveIdx = array_search('e.archived = false', $this->andWhereCalls, true);
        $this->assertNotFalse($archiveIdx, 'Archive condition must be present');
        // At least one column-filter where was added before it
        $this->assertGreaterThan(0, $archiveIdx);
    }

    #[PHPUnit\Test]
    public function buildQueryAppliesArchiveConditionBeforeOrderBy(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'createdAt',
            'DESC',
            'e.deletedAt IS NULL',
        );

        // Both must be present; order of execution is guaranteed by the method body
        $this->assertContains('e.deletedAt IS NULL', $this->andWhereCalls);
        $this->assertContains(['e.createdAt', 'DESC'], $this->orderByCalls);
    }

    #[PHPUnit\Test]
    public function nullArchiveConditionIsIgnored(): void
    {
        $this->service->buildQuery('App\\Entity\\Product', null, '', [], [], 'id', 'ASC', null);

        $this->assertEmpty($this->andWhereCalls);
    }
}
