<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextBareParent;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextChild;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextParent;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;
use Kachnitel\AdminBundle\Doctrine\Query\CastTextFunction;

/**
 * LIKE on a non-text column fails on PostgreSQL ("operator does not exist: integer ~~ unknown").
 * Text, relation, collection and dotted-path filters must cast such columns to text.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('cast-text-filter')]
final class EntityListQueryServiceCastTextTest extends TestCase
{
    private const CAST = 'ADMIN_CAST_TEXT';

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
    public function jsonFieldTextFilterCastsColumnAndBindsSubstring(): void
    {
        $qb = $this->build(CastTextChild::class, 'roles', 'PUR', ['type' => 'text', 'operator' => 'LIKE']);
        $dql = $qb->getDQL();
        $sql = $qb->getQuery()->getSQL();
        self::assertIsString($sql);

        $this->assertStringContainsString('LOWER(' . self::CAST . '(e.roles)) LIKE LOWER(:filter_roles)', $dql);
        $this->assertSame('%PUR%', $qb->getParameter('filter_roles')?->getValue());
        $this->assertStringContainsString('CAST(', $sql);
    }

    #[PHPUnit\Test]
    public function stringFieldTextFilterIsNotCast(): void
    {
        $qb = $this->build(CastTextChild::class, 'name', 'x', ['type' => 'text', 'operator' => 'LIKE']);
        $dql = $qb->getDQL();

        $this->assertStringNotContainsString(self::CAST, $dql);
        $this->assertStringContainsString('LOWER(e.name) LIKE LOWER(:filter_name)', $dql);
    }

    #[PHPUnit\Test]
    public function relationFilterOnIntegerIdIsCast(): void
    {
        $qb = $this->build(CastTextChild::class, 'bare', 'PO-00', $this->relation(CastTextBareParent::class, ['id']));
        $sql = $qb->getQuery()->getSQL();
        self::assertIsString($sql);

        $this->assertStringContainsString('LOWER(' . self::CAST . '(rel_bare.id)) LIKE LOWER(:filter_bare)', $qb->getDQL());
        $this->assertSame('%PO-00%', $qb->getParameter('filter_bare')?->getValue());
        $this->assertStringContainsString('CAST(', $sql);
    }

    #[PHPUnit\Test]
    public function relationFilterOnStringFieldIsNotCast(): void
    {
        $qb = $this->build(CastTextChild::class, 'parent', 'x', $this->relation(CastTextParent::class, ['name']));

        $this->assertStringNotContainsString(self::CAST, $qb->getDQL());
    }

    #[PHPUnit\Test]
    public function collectionFilterCastsOnlyNonTextSearchFields(): void
    {
        $qb = $this->build(CastTextParent::class, 'children', 'x', [
            'type' => 'collection',
            'targetClass' => CastTextChild::class,
            'searchFields' => ['id', 'name'],
            'operator' => 'LIKE',
        ]);

        $dql = $qb->getDQL();
        $sql = $qb->getQuery()->getSQL();
        self::assertIsString($sql);
        $this->assertStringContainsString('LOWER(' . self::CAST . '(sub_children.id)) LIKE LOWER(:filter_children)', $dql);
        $this->assertStringContainsString('LOWER(sub_children.name) LIKE LOWER(:filter_children)', $dql);
        $this->assertStringNotContainsString(self::CAST . '(sub_children.name)', $dql);
        $this->assertStringContainsString('CAST(', $sql);
    }

    #[PHPUnit\Test]
    public function nestedDotPathCastsOnlyWhenLeafIsNotText(): void
    {
        $qb = $this->build(CastTextParent::class, 'children', 'x', [
            'type' => 'collection',
            'targetClass' => CastTextChild::class,
            'searchFields' => ['parent.name', 'parent.id'],
            'operator' => 'LIKE',
        ]);

        $dql = $qb->getDQL();
        $this->assertStringContainsString('LOWER(' . self::CAST . '(sub_children_parent.id)) LIKE', $dql);
        $this->assertStringNotContainsString(self::CAST . '(sub_children_parent.name)', $dql);
    }

    /**
     * @param class-string $entityClass
     * @param array<string, mixed> $metadata
     */
    private function build(string $entityClass, string $column, string $value, array $metadata): \Doctrine\ORM\QueryBuilder
    {
        return $this->service->buildQuery(
            $entityClass,
            null,
            '',
            [$column => $value],
            [$column => $metadata],
            'id',
            'ASC',
        );
    }

    /**
     * @param class-string $target
     * @param list<string> $searchFields
     * @return array<string, mixed>
     */
    private function relation(string $target, array $searchFields): array
    {
        return [
            'type' => 'relation',
            'targetClass' => $target,
            'searchFields' => $searchFields,
            'operator' => 'LIKE',
        ];
    }

    #[PHPUnit\Test]
    #[PHPUnit\TestWith([MySQLPlatform::class, 'CAST(t0.id AS CHAR)'])]
    #[PHPUnit\TestWith([PostgreSQLPlatform::class, 'CAST(t0.id AS TEXT)'])]
    public function castTypeFollowsTheDatabasePlatform(string $platform, string $sql): void
    {
        $expression = $this->createStub(Node::class);
        $expression->method('dispatch')->willReturn('t0.id');
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn(new $platform());
        $walker = $this->createStub(SqlWalker::class);
        $walker->method('getConnection')->willReturn($connection);

        $function = new CastTextFunction(CastTextFunction::NAME);
        (new \ReflectionProperty($function, 'expression'))->setValue($function, $expression);

        self::assertSame($sql, $function->getSql($walker));
    }
}
