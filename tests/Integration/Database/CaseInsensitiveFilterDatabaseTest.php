<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Integration\Database;

use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextBareParent;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextChild;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextGuarded;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\CastTextParent;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Runs list filters against a real database and asserts on the returned rows, because the
 * SQL-string tests cannot show that LIKE matches regardless of case (SQLite and MySQL are
 * case-insensitive by default; PostgreSQL is not).
 *
 * Select the platform with TEST_DATABASE_URL, e.g. postgresql://user:pass@127.0.0.1:5432/db
 * or mysql://user:pass@127.0.0.1:3306/db. Defaults to in-memory SQLite.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('database')]
final class CaseInsensitiveFilterDatabaseTest extends TestCase
{
    private const ENTITIES = [CastTextParent::class, CastTextChild::class, CastTextBareParent::class, CastTextGuarded::class];

    private EntityManager $em;

    private EntityListQueryService $service;

    protected function setUp(): void
    {
        $this->em = $this->createEntityManager();
        $this->recreateSchema();

        $acme = new CastTextParent();
        $acme->name = 'Acme Corp';
        $other = new CastTextParent();
        $other->name = 'Globex';

        $john = new CastTextChild();
        $john->name = 'John Smith';
        $john->roles = ['ROLE_ADMIN'];
        $john->parent = $acme;

        $jane = new CastTextChild();
        $jane->name = 'jane doe';
        $jane->roles = ['ROLE_USER'];
        $jane->parent = $other;

        $guarded = new CastTextGuarded();
        $guarded->name = 'North Shore';
        $john->guarded = $guarded;

        foreach ([$acme, $other, $guarded, $john, $jane] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->em->clear();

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

    protected function tearDown(): void
    {
        $this->dropSchema();
        $this->em->getConnection()->close();
    }

    /** @return iterable<string, array{string}> */
    public static function searchTerms(): iterable
    {
        yield 'lower' => ['john'];
        yield 'upper' => ['JOHN'];
        yield 'mixed' => ['jOhN sMiTh'];
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('searchTerms')]
    public function textFilterMatchesRegardlessOfCase(string $term): void
    {
        $this->assertSame(['John Smith'], $this->names(CastTextChild::class, '', ['name' => $term], [
            'name' => ['type' => 'text', 'operator' => 'LIKE'],
        ]));
    }

    #[PHPUnit\Test]
    public function jsonColumnIsCastAndMatchedRegardlessOfCase(): void
    {
        $this->assertSame(['John Smith'], $this->names(CastTextChild::class, '', ['roles' => 'role_admin'], [
            'roles' => ['type' => 'text', 'operator' => 'LIKE'],
        ]));
    }

    #[PHPUnit\Test]
    public function relationFilterMatchesRegardlessOfCase(): void
    {
        $this->assertSame(['John Smith'], $this->names(CastTextChild::class, '', ['parent' => 'ACME'], [
            'parent' => $this->association('relation', CastTextParent::class, ['name']),
        ]));
    }

    #[PHPUnit\Test]
    public function collectionFilterMatchesRegardlessOfCase(): void
    {
        $this->assertSame(['Acme Corp'], $this->names(CastTextParent::class, '', ['children' => 'JOHN'], [
            'children' => $this->association('collection', CastTextChild::class, ['name']),
        ]));
    }

    #[PHPUnit\Test]
    public function globalSearchMatchesRegardlessOfCase(): void
    {
        $this->assertSame(['jane doe'], $this->names(CastTextChild::class, 'JANE', [], []));
    }

    /**
     * @param class-string $entityClass
     * @param array<string, mixed> $filters
     * @param array<string, array<string, mixed>> $metadata
     * @return list<string>
     */
    private function names(string $entityClass, string $search, array $filters, array $metadata): array
    {
        $result = $this->service->buildQuery($entityClass, null, $search, $filters, $metadata, 'id', 'ASC')
            ->getQuery()
            ->getResult();
        self::assertIsIterable($result);

        $names = [];
        foreach ($result as $entity) {
            self::assertTrue($entity instanceof CastTextChild || $entity instanceof CastTextParent);
            $names[] = $entity->name;
        }
        sort($names);

        return $names;
    }

    /**
     * @param class-string $target
     * @param list<string> $searchFields
     * @return array<string, mixed>
     */
    private function association(string $type, string $target, array $searchFields): array
    {
        return [
            'type' => $type,
            'targetClass' => $target,
            'searchFields' => $searchFields,
            'operator' => 'LIKE',
        ];
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    #[PHPUnit\TestWith(['%'])]
    #[PHPUnit\TestWith(['J_hn'])]
    #[PHPUnit\TestWith(['!'])]
    public function globalSearchTreatsWildcardsLiterally(string $search): void
    {
        $result = $this->service->getEntities(CastTextChild::class, null, $search, [], [], 'id', 'ASC', 1, 10);

        self::assertSame(0, $result['total']);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    #[PHPUnit\TestWith(['smith john', 1])]
    #[PHPUnit\TestWith(['  john   smith ', 1])]
    #[PHPUnit\TestWith(['john doe', 0])]
    #[PHPUnit\TestWith(['acme', 1])]
    #[PHPUnit\TestWith(['smith acme', 1])]
    #[PHPUnit\TestWith(['smith globex', 0])]
    public function globalSearchRequiresEveryWordAcrossFieldsAndRelations(string $search, int $total): void
    {
        $result = $this->service->getEntities(CastTextChild::class, null, $search, [], [], 'id', 'ASC', 1, 10);

        self::assertSame($total, $result['total']);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    public function globalSearchIncludesOnlyOptedInCollections(): void
    {
        self::assertSame(['name', 'children.name'], $this->service->getSearchableFieldNames(CastTextParent::class));
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    #[PHPUnit\TestWith(['smith', 1])]
    #[PHPUnit\TestWith(['acme smith', 1])]
    #[PHPUnit\TestWith(['john jane', 0])]
    #[PHPUnit\TestWith(['globex smith', 0])]
    public function globalSearchMatchesOptedInCollections(string $search, int $total): void
    {
        $result = $this->service->getEntities(CastTextParent::class, null, $search, [], [], 'id', 'ASC', 1, 10);

        self::assertSame($total, $result['total']);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    public function globalSearchUsesExplicitSearchFieldsEvenWhenNotText(): void
    {
        // explicitBare declares searchFields: ['id']; bare only has the identifier fallback
        $fields = $this->service->getSearchableFieldNames(CastTextChild::class);

        self::assertContains('explicitBare.id', $fields);
        self::assertNotContains('bare.id', $fields);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    public function globalSearchFollowsExplicitSearchFieldsIntoObjectAuthorizedRelations(): void
    {
        $result = $this->service->getEntities(CastTextChild::class, null, 'north', [], [], 'id', 'ASC', 1, 10);

        self::assertSame(1, $result['total']);
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    public function globalSearchFollowsDefaultSearchFieldsIntoObjectAuthorizedRelations(): void
    {
        self::assertContains('guardedDefault.name', $this->service->getSearchableFieldNames(CastTextChild::class));
    }

    #[PHPUnit\Test]
    #[PHPUnit\Group('global-search')]
    public function globalSearchDoesNotDropATermThatIsNotValidUtf8(): void
    {
        $result = $this->service->getEntities(CastTextChild::class, null, "smith\xB1", [], [], 'id', 'ASC', 1, 10);

        self::assertSame(0, $result['total']);
    }

    private function createEntityManager(): EntityManager
    {
        $url = getenv('TEST_DATABASE_URL');
        $url = is_string($url) && $url !== '' ? $url : 'sqlite:///:memory:';

        $params = (new DsnParser([
            'sqlite' => 'pdo_sqlite',
            'mysql' => 'pdo_mysql',
            'postgresql' => 'pdo_pgsql',
        ]))->parse($url);

        $config = ORMSetup::createAttributeMetadataConfiguration([dirname(__DIR__, 2) . '/Unit/Support/CastText'], true);
        $config->enableNativeLazyObjects(true);

        return new EntityManager(DriverManager::getConnection($params, $config), $config);
    }

    private function recreateSchema(): void
    {
        $this->dropSchema();
        (new SchemaTool($this->em))->createSchema($this->metadata());
    }

    private function dropSchema(): void
    {
        (new SchemaTool($this->em))->dropSchema($this->metadata());
    }

    /** @return list<\Doctrine\ORM\Mapping\ClassMetadata<object>> */
    private function metadata(): array
    {
        return array_map(fn (string $class) => $this->em->getClassMetadata($class), self::ENTITIES);
    }
}
