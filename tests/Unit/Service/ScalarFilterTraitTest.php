<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\GlobalSearch;
use Kachnitel\AdminBundle\Service\LikeExpressionBuilder;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Service\Traits\ScalarFilterTrait;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextChild;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use Kachnitel\AdminBundle\Tests\Unit\Support\ListQueryServiceFactory;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversTrait(ScalarFilterTrait::class)]
#[PHPUnit\UsesClass(ColumnPathQuery::class)]
#[PHPUnit\UsesClass(ColumnPathResolver::class)]
#[PHPUnit\UsesClass(EntityListQueryService::class)]
#[PHPUnit\UsesClass(GlobalSearch::class)]
#[PHPUnit\UsesClass(LikeExpressionBuilder::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\UsesClass(SearchableFields::class)]
#[PHPUnit\Group('global-search')]
final class ScalarFilterTraitTest extends TestCase
{
    #[PHPUnit\Test]
    public function likeFilterLowercasesColumnAndParameter(): void
    {
        $service = ListQueryServiceFactory::create(EntityManagerFactory::create(), $this->createStub(ColumnPermissionService::class));

        $qb = $service->buildQuery(
            entityClass: CastTextChild::class,
            repositoryMethod: null,
            search: '',
            columnFilters: ['name' => 'JoHn'],
            filterMetadata: ['name' => ['type' => 'text', 'operator' => 'LIKE']],
            sortBy: 'id',
            sortDirection: 'ASC',
        );

        self::assertStringContainsString('LOWER(e.name) LIKE LOWER(:filter_name)', $qb->getDQL());
        self::assertSame('%JoHn%', $qb->getParameter('filter_name')?->getValue());
    }
}
