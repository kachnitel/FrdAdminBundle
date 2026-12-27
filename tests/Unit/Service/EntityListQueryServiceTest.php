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
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;

#[PHPUnit\Group('entity-list')]
#[PHPUnit\Group('query')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class EntityListQueryServiceTest extends TestCase
{
    private EntityListQueryService $service;
    private MockObject&EntityManagerInterface $em;
    private MockObject&QueryBuilder $qb;
    private EntityListQueryServiceTestRepository $repository;

    /** @var list<array{string, string}> */
    private array $orderByCalls = [];
    /** @var list<mixed> */
    private array $andWhereCalls = [];
    /** @var list<array{string, mixed}> */
    private array $setParameterCalls = [];

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->qb = $this->createMock(QueryBuilder::class);
        $expr = new Expr();
        $classMetadata = $this->getMockBuilder(ClassMetadata::class)
            ->setConstructorArgs(['App\\Entity\\Product'])
            ->onlyMethods(['getFieldNames', 'hasField', 'getTypeOfField'])
            ->getMock();
        $this->repository = new EntityListQueryServiceTestRepository($this->em, $classMetadata, $this->qb);

        $this->em->method('getRepository')->willReturn($this->repository);
        $this->em->method('getClassMetadata')->willReturn($classMetadata);

        $this->orderByCalls = [];
        $this->andWhereCalls = [];
        $this->setParameterCalls = [];

        $this->qb->method('orderBy')->willReturnCallback(function (string $sort, string $order) {
            $this->orderByCalls[] = [$sort, $order];
            return $this->qb;
        });
        $this->qb->method('andWhere')->willReturnCallback(function (mixed $where) {
            $this->andWhereCalls[] = $where;
            return $this->qb;
        });
        $this->qb->method('orWhere')->willReturnSelf();
        $this->qb->method('setParameter')->willReturnCallback(function (string $key, mixed $value) {
            $this->setParameterCalls[] = [$key, $value];
            return $this->qb;
        });
        $this->qb->method('setFirstResult')->willReturnSelf();
        $this->qb->method('setMaxResults')->willReturnSelf();
        $this->qb->method('expr')->willReturn($expr);

        // Mock ClassMetadata methods
        $classMetadata->method('getFieldNames')->willReturn(['id', 'name', 'description']);
        $classMetadata->method('hasField')->willReturn(true);
        $classMetadata->method('getTypeOfField')->willReturnCallback(fn (string $field): string => match ($field) {
            'id' => 'integer',
            'name' => 'string',
            'description' => 'text',
            default => 'string',
        });

        $this->service = new EntityListQueryService($this->em, new ListQueryColumnGuard($this->em, $this->permissiveColumnPermissions()), new ColumnPathQuery($this->em, new ListQueryColumnGuard($this->em, $this->permissiveColumnPermissions()), new ColumnPathResolver($this->em)), new SearchableFields($this->em, new ListQueryColumnGuard($this->em, $this->permissiveColumnPermissions()), new ColumnPathResolver($this->em)));
    }

    private function permissiveColumnPermissions(): ColumnPermissionService
    {
        $permissions = $this->createStub(ColumnPermissionService::class);
        $permissions->method('canPerformAction')->willReturn(true);

        return $permissions;
    }

    #[PHPUnit\Test]
    public function buildQueryWithEmptyFiltersOnlyAppliesSort(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'id',
            'ASC'
        );

        $this->assertSame([['e.id', 'ASC']], $this->orderByCalls);
        $this->assertEmpty($this->andWhereCalls);
        $this->assertEmpty($this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithSingleFilterAppliesWhereClause(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['name' => 'Test Product'],
            ['name' => ['type' => 'text']],
            'id',
            'ASC'
        );

        $this->assertNotEmpty($this->andWhereCalls);
        $this->assertNotEmpty($this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithMultipleFiltersAppliesMultipleWhereClauses(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [
                'name' => 'Test',
                'status' => 'active',
            ],
            [
                'name' => ['type' => 'text'],
                'status' => ['type' => 'enum'],
            ],
            'id',
            'ASC'
        );

        // Each filter should produce an andWhere call
        $this->assertCount(2, $this->andWhereCalls);
        $this->assertCount(2, $this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithSingleEnumFilterAppliesEqualityWhere(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['status' => 'active'],
            ['status' => ['type' => 'enum']],
            'id',
            'ASC'
        );

        $this->assertCount(1, $this->andWhereCalls);
        $this->assertCount(1, $this->setParameterCalls);
        $this->assertSame('filter_status', $this->setParameterCalls[0][0]);
        $this->assertSame('active', $this->setParameterCalls[0][1]);
    }

    #[PHPUnit\Test]
    public function buildQueryWithGlobalSearchAppliesSearchFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            'search term',
            [],
            [],
            'id',
            'ASC'
        );

        // One andWhere and one wildcard-wrapped parameter per word
        $this->assertCount(2, $this->andWhereCalls);
        $this->assertCount(2, $this->setParameterCalls);
        $this->assertSame(['globalSearch0', '%search%'], array_slice($this->setParameterCalls[0], 0, 2));
        $this->assertSame(['globalSearch1', '%term%'], array_slice($this->setParameterCalls[1], 0, 2));
    }

    #[PHPUnit\Test]
    public function buildQueryWithCustomRepositoryMethodUsesRepositoryQueryBuilder(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            'findActive',
            '',
            [],
            [],
            'id',
            'ASC'
        );

        $this->assertSame([['e.id', 'ASC']], $this->orderByCalls);
        $this->assertSame(['findActive'], $this->repository->repositoryMethodCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithAscendingSortUsesASC(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'name',
            'ASC'
        );

        $this->assertSame([['e.name', 'ASC']], $this->orderByCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithDescendingSortUsesDESC(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'id',
            'DESC'
        );

        $this->assertSame([['e.id', 'DESC']], $this->orderByCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithDotNotationSortPrefixesAlias(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [],
            [],
            'category.name',
            'ASC'
        );

        $this->assertSame([['e.category.name', 'ASC']], $this->orderByCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithNullFilterValueSkipsFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['name' => null],
            ['name' => ['type' => 'text']],
            'id',
            'ASC'
        );

        // Null values should be skipped — no where clause added
        $this->assertEmpty($this->andWhereCalls);
        $this->assertEmpty($this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithEmptyStringFilterValueSkipsFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['name' => ''],
            ['name' => ['type' => 'text']],
            'id',
            'ASC'
        );

        // Empty string values should be skipped
        $this->assertEmpty($this->andWhereCalls);
        $this->assertEmpty($this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithSearchAndFiltersAppliesBoth(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            'laptop',
            ['status' => 'active'],
            ['status' => ['type' => 'enum']],
            'id',
            'ASC'
        );

        // Should have andWhere calls from both global search and column filter
        $this->assertGreaterThanOrEqual(2, count($this->andWhereCalls));
        // Global search parameter + filter parameter
        $this->assertGreaterThanOrEqual(2, count($this->setParameterCalls));
    }

    #[PHPUnit\Test]
    public function buildQueryWithRepositoryMethodAndFiltersCombinesBoth(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            'findPublished',
            '',
            ['status' => 'active'],
            ['status' => ['type' => 'enum']],
            'createdAt',
            'DESC'
        );

        $this->assertSame([['e.createdAt', 'DESC']], $this->orderByCalls);
        $this->assertNotEmpty($this->andWhereCalls);
        $this->assertSame(['findPublished'], $this->repository->repositoryMethodCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithComplexFilterCombinationAppliesAllFilters(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            [
                'name' => 'Product',
                'status' => 'active',
                'minPrice' => 10,
                'maxPrice' => 100,
            ],
            [
                'name' => ['type' => 'text'],
                'status' => ['type' => 'enum'],
                'minPrice' => ['type' => 'number'],
                'maxPrice' => ['type' => 'number'],
            ],
            'name',
            'ASC'
        );

        $this->assertSame([['e.name', 'ASC']], $this->orderByCalls);
        // Each of the 4 filters should produce at least one andWhere
        $this->assertCount(4, $this->andWhereCalls);
        $this->assertCount(4, $this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryPassesEntityClassToRepository(): void
    {
        $this->em->expects($this->once())
            ->method('getRepository')
            ->with('App\\Entity\\Order');

        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            [],
            [],
            'id',
            'ASC'
        );
    }

    #[PHPUnit\Test]
    public function buildQueryWithArrayFilterValuesAppliesFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['status' => ['active', 'pending']],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        $this->assertCount(1, $this->andWhereCalls);
        $this->assertCount(1, $this->setParameterCalls);
        $this->assertSame('filter_status', $this->setParameterCalls[0][0]);
        $this->assertSame(['active', 'pending'], $this->setParameterCalls[0][1]);
    }

    #[PHPUnit\Test]
    public function buildQueryWithNumericFilterValuesAppliesFilters(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            ['quantity' => 100, 'price' => 99.99],
            [
                'quantity' => ['type' => 'number'],
                'price' => ['type' => 'number'],
            ],
            'id',
            'ASC'
        );

        // Two numeric filters should each produce a where clause
        $this->assertCount(2, $this->andWhereCalls);
        $this->assertCount(2, $this->setParameterCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithInOperatorAndArrayValue(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['status' => ['pending', 'approved']],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        $this->assertCount(1, $this->andWhereCalls);
        $this->assertCount(1, $this->setParameterCalls);
        $this->assertSame('filter_status', $this->setParameterCalls[0][0]);
        $this->assertSame(['pending', 'approved'], $this->setParameterCalls[0][1]);
    }

    #[PHPUnit\Test]
    public function buildQueryWithInOperatorAndJsonStringValue(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['status' => '["pending","approved","rejected"]'],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        $this->assertCount(1, $this->andWhereCalls);
        $this->assertCount(1, $this->setParameterCalls);
        $this->assertSame('filter_status', $this->setParameterCalls[0][0]);
        $this->assertSame(['pending', 'approved', 'rejected'], $this->setParameterCalls[0][1]);
    }

    #[PHPUnit\Test]
    public function buildQueryWithInOperatorAndSingleStringValueFallsBack(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['status' => 'pending'],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        // Single string that's not valid JSON should fall back to single-value IN
        $this->assertCount(1, $this->andWhereCalls);
        $this->assertCount(1, $this->setParameterCalls);
        $this->assertSame('filter_status', $this->setParameterCalls[0][0]);
        $this->assertSame(['pending'], $this->setParameterCalls[0][1]);
    }

    #[PHPUnit\Test]
    public function buildQueryWithInOperatorAndEmptyArraySkipsFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['status' => []],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        // Empty array should skip the filter entirely
        $this->assertEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithInOperatorAndEmptyJsonArraySkipsFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['status' => '[]'],
            ['status' => ['type' => 'enum', 'operator' => 'IN', 'multiple' => true]],
            'id',
            'ASC'
        );

        // JSON "[]" should be decoded to empty array and skip the filter
        $this->assertEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithCollectionFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['tags' => 'important'],
            [
                'tags' => [
                    'type' => 'collection',
                    'searchFields' => ['name'],
                    'targetClass' => 'App\\Entity\\Tag',
                ],
            ],
            'id',
            'ASC'
        );

        $this->assertNotEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithCollectionFilterMultipleSearchFields(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['attributes' => 'searchterm'],
            [
                'attributes' => [
                    'type' => 'collection',
                    'searchFields' => ['display', 'attr'],
                    'targetClass' => 'App\\Entity\\Attribute',
                ],
            ],
            'id',
            'ASC'
        );

        $this->assertNotEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithCollectionFilterEmptySearchFieldsSkipsFilter(): void
    {
        $this->service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            ['tags' => 'searchterm'],
            [
                'tags' => [
                    'type' => 'collection',
                    'searchFields' => [],
                    'targetClass' => 'App\\Entity\\Tag',
                ],
            ],
            'id',
            'ASC'
        );

        // Empty searchFields should skip the collection filter
        $this->assertEmpty($this->andWhereCalls);
    }

    #[PHPUnit\Test]
    public function buildQueryWithCollectionFilterGeneratesExistsWithMemberOf(): void
    {
        // Need real QueryBuilder to verify DQL generation
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(EntityRepository::class);

        // Create a real QueryBuilder that we can inspect
        $realQb = new \Doctrine\ORM\QueryBuilder($em);
        // @phpstan-ignore argument.type (Test entity class doesn't exist)
        $realQb->select('e')->from('App\\Entity\\Order', 'e');

        $em->method('getRepository')->willReturn($repository);
        $repository->method('createQueryBuilder')->willReturn($realQb);

        $service = new EntityListQueryService($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathQuery($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)), new SearchableFields($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)));

        $filters = ['attributes' => 'searchterm'];
        $filterMetadata = [
            'attributes' => [
                'type' => 'collection',
                'searchFields' => ['display', 'attr'],
                'targetClass' => 'App\\Entity\\Attribute',
            ],
        ];

        $result = $service->buildQuery(
            'App\\Entity\\Order',
            null,
            '',
            $filters,
            $filterMetadata,
            'id',
            'ASC'
        );

        $dql = $result->getDQL();

        // Verify EXISTS clause with MEMBER OF syntax
        $this->assertStringContainsString('EXISTS', $dql);
        $this->assertStringContainsString('MEMBER OF', $dql);
        $this->assertStringContainsString('App\\Entity\\Attribute', $dql);
        $this->assertStringContainsString('e.attributes', $dql);
        $this->assertStringContainsString('LOWER(sub_attributes.display) LIKE', $dql);
        $this->assertStringContainsString('LOWER(sub_attributes.attr) LIKE', $dql);
    }

    #[PHPUnit\Test]
    public function buildQueryWithRelationFilterAlsoMatchesById(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(EntityRepository::class);
        $em->method('getExpressionBuilder')->willReturn(new \Doctrine\ORM\Query\Expr());

        $realQb = new \Doctrine\ORM\QueryBuilder($em);
        // @phpstan-ignore argument.type (Test entity class doesn't exist)
        $realQb->select('e')->from('App\\Entity\\Product', 'e');

        $em->method('getRepository')->willReturn($repository);
        $repository->method('createQueryBuilder')->willReturn($realQb);

        $service = new EntityListQueryService($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathQuery($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)), new SearchableFields($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)));

        $filters = ['category' => '42'];
        $filterMetadata = [
            'category' => [
                'type' => 'relation',
                'searchFields' => ['name'],
            ],
        ];

        $result = $service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            $filters,
            $filterMetadata,
            'id',
            'ASC'
        );

        $dql = $result->getDQL();

        // Verify both LIKE and exact ID match are present
        $this->assertStringContainsString('LOWER(rel_category.name) LIKE', $dql);
        $this->assertStringContainsString('rel_category.id =', $dql);
    }

    #[PHPUnit\Test]
    public function buildQueryWithRelationFilterDoesNotMatchByIdForNonNumeric(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(EntityRepository::class);
        $em->method('getExpressionBuilder')->willReturn(new \Doctrine\ORM\Query\Expr());

        $realQb = new \Doctrine\ORM\QueryBuilder($em);
        // @phpstan-ignore argument.type (Test entity class doesn't exist)
        $realQb->select('e')->from('App\\Entity\\Product', 'e');

        $em->method('getRepository')->willReturn($repository);
        $repository->method('createQueryBuilder')->willReturn($realQb);

        $service = new EntityListQueryService($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathQuery($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)), new SearchableFields($em, new ListQueryColumnGuard($em, $this->permissiveColumnPermissions()), new ColumnPathResolver($em)));

        $filters = ['category' => 'Electronics'];
        $filterMetadata = [
            'category' => [
                'type' => 'relation',
                'searchFields' => ['name'],
            ],
        ];

        $result = $service->buildQuery(
            'App\\Entity\\Product',
            null,
            '',
            $filters,
            $filterMetadata,
            'id',
            'ASC'
        );

        $dql = $result->getDQL();

        // Verify LIKE is present but not exact ID match
        $this->assertStringContainsString('LOWER(rel_category.name) LIKE', $dql);
        $this->assertStringNotContainsString('rel_category.id =', $dql);
    }

    #[PHPUnit\Test]
    public function preloadLeavesCompositeIdentifiersLazy(): void
    {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('getIdentifierFieldNames')->willReturn(['orderId', 'line']);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($metadata);
        $em->expects($this->never())->method('createQueryBuilder');
        $resolver = $this->createStub(ColumnPathResolver::class);
        $resolver->method('configuredPaths')->willReturn(['order.status' => 'order.status']);
        $resolver->method('resolve')->willReturn(new ColumnPath(
            'order.status', [['class' => \stdClass::class, 'property' => 'order']], \stdClass::class, 'status', false,
        ));
        $guard = new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class));

        (new ColumnPathQuery($em, $guard, $resolver))->preload(\stdClass::class, [new \stdClass()]);
    }

    #[PHPUnit\Test]
    public function pathThroughSomethingThatIsNotARelationIsNotTreatedAsNonText(): void
    {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('hasAssociation')->willReturn(false);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($metadata);
        $guard = new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class));
        $pathQuery = new ColumnPathQuery($em, $guard, new ColumnPathResolver($em));

        self::assertFalse($pathQuery->isNonTextField(\stdClass::class, 'address.zip', ['string']));
    }
}

/** @extends EntityRepository<object> */
final class EntityListQueryServiceTestRepository extends EntityRepository
{
    /** @var list<string> */
    public array $repositoryMethodCalls = [];

    public function __construct(
        EntityManagerInterface $em,
        ClassMetadata $class,
        private readonly QueryBuilder $queryBuilder,
    ) {
        parent::__construct($em, $class);
    }

    public function createQueryBuilder(string $alias, ?string $indexBy = null): QueryBuilder
    {
        return $this->queryBuilder;
    }

    public function findActive(): QueryBuilder
    {
        $this->repositoryMethodCalls[] = __FUNCTION__;

        return $this->queryBuilder;
    }

    public function findPublished(): QueryBuilder
    {
        $this->repositoryMethodCalls[] = __FUNCTION__;

        return $this->queryBuilder;
    }
}
