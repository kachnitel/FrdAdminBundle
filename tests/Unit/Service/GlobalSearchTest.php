<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManager;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Doctrine\ORM\QueryBuilder;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Kachnitel\AdminBundle\Service\GlobalSearch;
use Kachnitel\AdminBundle\Service\LikeExpressionBuilder;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Service\SearchScope;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchBare;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchOrder;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use Kachnitel\AdminBundle\Doctrine\Query\CastTextFunction;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(GlobalSearch::class)]
#[PHPUnit\CoversMethod(ColumnPathQuery::class, 'searchField')]
#[PHPUnit\UsesClass(ColumnPathQuery::class)]
#[PHPUnit\UsesClass(ColumnPathResolver::class)]
#[PHPUnit\UsesClass(LikeExpressionBuilder::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\UsesClass(SearchableFields::class)]
#[PHPUnit\UsesClass(SearchScope::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\UsesClass(ColumnFilter::class)]
#[PHPUnit\UsesClass(ColumnPath::class)]
#[PHPUnit\UsesClass(PropertyReflection::class)]
#[PHPUnit\UsesClass(CastTextFunction::class)]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAdminAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttributes')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getColumnFilterAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getPropertyAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'resolveRealClass')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getClassName')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getRealClass')]
#[PHPUnit\Group('global-search')]
final class GlobalSearchTest extends TestCase
{
    private EntityManager $em;

    private GlobalSearch $search;

    protected function setUp(): void
    {
        $this->em = EntityManagerFactory::create(__DIR__ . '/../Support/Search');
        $permissions = $this->createStub(ColumnPermissionService::class);
        $permissions->method('canPerformAction')->willReturn(true);
        $guard = new ListQueryColumnGuard($this->em, $permissions);
        $resolver = new ColumnPathResolver($this->em);
        $paths = new ColumnPathQuery($this->em, $guard, $resolver);

        $this->search = new GlobalSearch(
            $this->em,
            $paths,
            new SearchableFields($this->em, $guard, $resolver),
            new LikeExpressionBuilder($this->em, $paths),
        );
    }

    #[PHPUnit\Test]
    public function requiresEveryWordWithWildcardsTakenLiterally(): void
    {
        $qb = $this->apply(SearchOrder::class, ' 50%  a_b! ');

        self::assertSame('%50!%%', $qb->getParameter('globalSearch0')?->getValue());
        self::assertSame('%a!_b!!%', $qb->getParameter('globalSearch1')?->getValue());
        self::assertCount(2, $qb->getParameters());
        self::assertStringContainsString('LEFT JOIN e.customer rel_customer', $qb->getDQL());
        self::assertStringContainsString('MEMBER OF e.labels', $qb->getDQL());
        // Doctrine parses it, so the DQL is well formed
        self::assertNotEmpty($qb->getQuery()->getSQL());
    }

    #[PHPUnit\Test]
    public function keepsATermThatIsNotValidUtf8(): void
    {
        $qb = $this->apply(SearchOrder::class, "smith\xB1");

        self::assertSame('%smith?%', $qb->getParameter('globalSearch0')?->getValue());
    }

    #[PHPUnit\Test]
    #[PHPUnit\TestWith([SearchOrder::class, '   '])]
    #[PHPUnit\TestWith([SearchBare::class, 'smith'])]
    public function leavesTheQueryAloneWithoutWordsOrSearchableFields(string $class, string $term): void
    {
        /** @var class-string $class */
        $qb = $this->apply($class, $term);

        self::assertSame('SELECT e FROM ' . $class . ' e', $qb->getDQL());
    }

    #[PHPUnit\Test]
    public function namesEveryFieldItSearches(): void
    {
        self::assertContains('labels.name', $this->search->fieldNames(SearchOrder::class));
        self::assertContains('customer.email', $this->search->fieldNames(SearchOrder::class));
    }

    /** @param class-string $class */
    private function apply(string $class, string $term): QueryBuilder
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from($class, 'e');
        $this->search->apply($qb, $class, $term);

        return $qb;
    }
}
