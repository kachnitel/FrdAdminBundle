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
use Kachnitel\AdminBundle\Tests\Integration\Database\Fixtures\QueryCompatibilityEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Exercises sorting, filtering, pagination, and repository queries against each configured database driver.
 * Used in CI to ensure that the query service works with all supported database platforms.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('database')]
final class QueryCompatibilityDatabaseTest extends TestCase
{
    private EntityManager $em;

    private EntityListQueryService $service;

    protected function setUp(): void
    {
        $this->em = $this->createEntityManager();
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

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
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        (new SchemaTool($this->em))->dropSchema($metadata);
        $this->em->getConnection()->close();
    }

    #[PHPUnit\Test]
    public function sortingAndPaginationReturnTheExpectedRowsAndCount(): void
    {
        foreach (['Delta', 'Bravo', 'Charlie', 'Alpha'] as $name) {
            $this->createEntity($name);
        }
        $this->em->flush();

        $ascending = $this->service->getEntities(
            entityClass: QueryCompatibilityEntity::class,
            repositoryMethod: null,
            search: '',
            columnFilters: [],
            filterMetadata: [],
            sortBy: 'name',
            sortDirection: 'ASC',
            page: 2,
            itemsPerPage: 2,
        );

        self::assertSame(4, $ascending['total']);
        self::assertSame(2, $ascending['page']);
        self::assertSame(['Charlie', 'Delta'], $this->names($ascending['entities']));

        $descending = $this->service->getEntities(
            entityClass: QueryCompatibilityEntity::class,
            repositoryMethod: null,
            search: '',
            columnFilters: [],
            filterMetadata: [],
            sortBy: 'name',
            sortDirection: 'DESC',
            page: 1,
            itemsPerPage: 2,
        );

        self::assertSame(['Delta', 'Charlie'], $this->names($descending['entities']));
    }

    #[PHPUnit\Test]
    public function relationFilterFindsRowsThroughTheJoin(): void
    {
        $acme = $this->createEntity('Acme');
        $globex = $this->createEntity('Globex');
        $this->createEntity('Matched child', parent: $acme);
        $this->createEntity('Other child', parent: $globex);
        $this->em->flush();

        $result = $this->service->getEntities(
            entityClass: QueryCompatibilityEntity::class,
            repositoryMethod: null,
            search: '',
            columnFilters: ['parent' => 'ACME'],
            filterMetadata: [
                'parent' => [
                    'type' => 'relation',
                    'targetClass' => QueryCompatibilityEntity::class,
                    'searchFields' => ['name'],
                    'operator' => 'LIKE',
                ],
            ],
            sortBy: 'name',
            sortDirection: 'ASC',
            page: 1,
            itemsPerPage: 10,
        );

        self::assertSame(['Matched child'], $this->names($result['entities']));
    }

    #[PHPUnit\Test]
    public function collectionFilterFindsRowsThroughTheExistsSubquery(): void
    {
        $owner = $this->createEntity('Owner');
        $otherOwner = $this->createEntity('Other owner');
        $this->createEntity('Matching child', parent: $owner);
        $this->createEntity('Unrelated child', parent: $otherOwner);
        $this->em->flush();

        $result = $this->service->getEntities(
            entityClass: QueryCompatibilityEntity::class,
            repositoryMethod: null,
            search: '',
            columnFilters: ['children' => 'matching'],
            filterMetadata: [
                'children' => [
                    'type' => 'collection',
                    'targetClass' => QueryCompatibilityEntity::class,
                    'searchFields' => ['name'],
                    'operator' => 'LIKE',
                ],
            ],
            sortBy: 'name',
            sortDirection: 'ASC',
            page: 1,
            itemsPerPage: 10,
        );

        self::assertSame(['Owner'], $this->names($result['entities']));
    }

    #[PHPUnit\Test]
    public function repositoryQueryCombinesWithFiltersSortingAndPagination(): void
    {
        $this->createEntity('Aardvark', active: false);
        $this->createEntity('Charlie');
        $this->createEntity('Alpha');
        $this->em->flush();

        $result = $this->service->getEntities(
            entityClass: QueryCompatibilityEntity::class,
            repositoryMethod: 'createActiveQueryBuilder',
            search: '',
            columnFilters: ['name' => 'a'],
            filterMetadata: ['name' => ['type' => 'text', 'operator' => 'LIKE']],
            sortBy: 'name',
            sortDirection: 'ASC',
            page: 1,
            itemsPerPage: 1,
        );

        self::assertSame(2, $result['total']);
        self::assertSame(['Alpha'], $this->names($result['entities']));
    }

    private function createEntity(
        string $name,
        bool $active = true,
        ?QueryCompatibilityEntity $parent = null,
    ): QueryCompatibilityEntity {
        $entity = new QueryCompatibilityEntity();
        $entity->name = $name;
        $entity->active = $active;
        $entity->parent = $parent;
        $parent?->children->add($entity);
        $this->em->persist($entity);

        return $entity;
    }

    /**
     * @param array<int|string, object> $entities
     * @return list<string>
     */
    private function names(array $entities): array
    {
        return array_values(array_map(
            static function (object $entity): string {
                self::assertInstanceOf(QueryCompatibilityEntity::class, $entity);

                return $entity->name;
            },
            $entities,
        ));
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

        $config = ORMSetup::createAttributeMetadataConfiguration([__DIR__ . '/Fixtures'], true);
        $config->enableNativeLazyObjects(true);

        return new EntityManager(DriverManager::getConnection($params, $config), $config);
    }
}
