<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextChild;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextParent;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * LIKE is case-sensitive on PostgreSQL (and on case-sensitive MySQL collations), so list
 * filtering must compare LOWER(column) with LOWER(:param) for every LIKE-based filter.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('case-insensitive-filter')]
final class EntityListQueryServiceCaseInsensitiveTest extends TestCase
{
    private EntityManagerInterface $em;

    private EntityListQueryService $service;

    protected function setUp(): void
    {
        $this->em = EntityManagerFactory::create();
        $this->service = new EntityListQueryService(
            $this->em,
            new ListQueryColumnGuard(
                $this->em,
                new ColumnPermissionService($this->createStub(AuthorizationCheckerInterface::class)),
            ),
            new ColumnPathQuery($this->em, new ListQueryColumnGuard(
                $this->em,
                new ColumnPermissionService($this->createStub(AuthorizationCheckerInterface::class)),
            ), new ColumnPathResolver($this->em)),
            new SearchableFields($this->em, new ListQueryColumnGuard(
                $this->em,
                new ColumnPermissionService($this->createStub(AuthorizationCheckerInterface::class)),
            ), new ColumnPathResolver($this->em)),
        );
    }

    #[PHPUnit\Test]
    public function textFilterComparesLowercasedColumnAndParameter(): void
    {
        $qb = $this->filter(CastTextChild::class, 'name', 'JoHn', ['type' => 'text', 'operator' => 'LIKE']);

        $this->assertStringContainsString('LOWER(e.name) LIKE LOWER(:filter_name)', $qb->getDQL());
        $this->assertSame('%JoHn%', $qb->getParameter('filter_name')?->getValue());
        $this->assertStringContainsString('LOWER(', $this->sql($qb));
    }

    #[PHPUnit\Test]
    public function nonLikeTextOperatorIsLeftUntouched(): void
    {
        $qb = $this->filter(CastTextChild::class, 'name', 'John', ['type' => 'text', 'operator' => '=']);

        $this->assertStringContainsString('e.name = :filter_name', $qb->getDQL());
        $this->assertStringNotContainsString('LOWER', $qb->getDQL());
    }

    #[PHPUnit\Test]
    public function castColumnIsLowercasedAfterCast(): void
    {
        $qb = $this->filter(CastTextChild::class, 'roles', 'Admin', ['type' => 'text', 'operator' => 'LIKE']);

        $this->assertStringContainsString(
            'LOWER(ADMIN_CAST_TEXT(e.roles)) LIKE LOWER(:filter_roles)',
            $qb->getDQL(),
        );
        $this->assertStringContainsString('LOWER(CAST(', $this->sql($qb));
    }

    #[PHPUnit\Test]
    public function relationFilterIsCaseInsensitive(): void
    {
        $qb = $this->filter(CastTextChild::class, 'parent', 'Foo', $this->association('relation', CastTextParent::class, ['name']));

        $this->assertStringContainsString('LOWER(rel_parent.name) LIKE LOWER(:filter_parent)', $qb->getDQL());
    }

    #[PHPUnit\Test]
    public function collectionFilterIsCaseInsensitive(): void
    {
        $qb = $this->filter(CastTextParent::class, 'children', 'Foo', $this->association(
            'collection',
            CastTextChild::class,
            ['name', 'parent.name'],
        ));

        $dql = $qb->getDQL();
        $this->assertStringContainsString('LOWER(sub_children.name) LIKE LOWER(:filter_children)', $dql);
        $this->assertStringContainsString('LOWER(sub_children_parent.name) LIKE LOWER(:filter_children)', $dql);
        $this->assertStringNotContainsString(' LIKE :', $dql);
    }

    #[PHPUnit\Test]
    public function globalSearchIsCaseInsensitive(): void
    {
        $qb = $this->service->buildQuery(CastTextChild::class, null, 'JoHn', [], [], 'id', 'ASC');

        $this->assertStringContainsString('LOWER(e.name) LIKE LOWER(:globalSearch0)', $qb->getDQL());
        $this->assertSame('%JoHn%', $qb->getParameter('globalSearch0')?->getValue());
    }

    /**
     * @param class-string $entityClass
     * @param array<string, mixed> $metadata
     */
    private function filter(string $entityClass, string $column, string $value, array $metadata): QueryBuilder
    {
        return $this->service->buildQuery($entityClass, null, '', [$column => $value], [$column => $metadata], 'id', 'ASC');
    }

    /**
     * @param class-string $target
     * @param list<string> $searchFields
     * @return array<string, mixed>
     */
    private function association(string $type, string $target, array $searchFields): array
    {
        return ['type' => $type, 'targetClass' => $target, 'searchFields' => $searchFields, 'operator' => 'LIKE'];
    }

    private function sql(QueryBuilder $qb): string
    {
        $sql = $qb->getQuery()->getSQL();
        self::assertIsString($sql);

        return $sql;
    }
}
