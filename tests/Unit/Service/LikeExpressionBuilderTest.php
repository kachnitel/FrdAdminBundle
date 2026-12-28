<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManager;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Kachnitel\AdminBundle\Service\LikeExpressionBuilder;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchCustomer;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchOrder;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(LikeExpressionBuilder::class)]
#[PHPUnit\UsesClass(ColumnPathQuery::class)]
#[PHPUnit\UsesClass(ColumnPathResolver::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\Group('global-search')]
final class LikeExpressionBuilderTest extends TestCase
{
    private LikeExpressionBuilder $builder;

    protected function setUp(): void
    {
        /** @var EntityManager $em */
        $em = EntityManagerFactory::create(__DIR__ . '/../Support/Search');
        $guard = new ListQueryColumnGuard($em, $this->createStub(ColumnPermissionService::class));
        $this->builder = new LikeExpressionBuilder($em, new ColumnPathQuery($em, $guard, new ColumnPathResolver($em)));
    }

    #[PHPUnit\Test]
    public function lowercasesBothSidesAndCastsOnlyNonTextFields(): void
    {
        self::assertSame('LOWER(e.name)', $this->builder->text(SearchCustomer::class, 'name', 'e.name'));
        self::assertSame('LOWER(ADMIN_CAST_TEXT(e.age))', $this->builder->text(SearchCustomer::class, 'age', 'e.age'));
        self::assertSame('LOWER(e.age)', $this->builder->text(null, 'age', 'e.age'));
        self::assertSame('LOWER(:term)', $this->builder->parameter('term'));
    }

    #[PHPUnit\Test]
    public function buildsNoSubqueryWithoutSomethingToMatch(): void
    {
        self::assertNull($this->builder->existsInCollection('sub', 'labels', SearchCustomer::class, [], 'term'));
    }

    #[PHPUnit\Test]
    public function joinsNestedFieldsInsideTheSubqueryAndAppendsTheSuffix(): void
    {
        $dql = $this->builder->existsInCollection(
            'sub',
            'customers',
            SearchCustomer::class,
            ['name', 'country.name'],
            'term',
            ['sub.id = :id'],
            " ESCAPE '!'",
        );

        self::assertSame(
            'EXISTS (SELECT 1 FROM ' . SearchCustomer::class . ' sub LEFT JOIN sub.country sub_country'
            . ' WHERE sub MEMBER OF e.customers AND (LOWER(sub.name) LIKE LOWER(:term) ESCAPE \'!\''
            . ' OR LOWER(sub_country.name) LIKE LOWER(:term) ESCAPE \'!\' OR sub.id = :id))',
            $dql,
        );
    }
}
