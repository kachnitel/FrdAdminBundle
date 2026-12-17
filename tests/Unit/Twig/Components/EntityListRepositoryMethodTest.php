<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Components;

use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\AdminBundle\Config\EntityListConfig;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\CollectionScopeResolver;
use Kachnitel\AdminBundle\Service\EntityListBatchService;
use Kachnitel\AdminBundle\Service\EntityListColumnService;
use Kachnitel\AdminBundle\Service\EntityListPermissionService;
use Kachnitel\AdminBundle\Service\Preferences\AdminPreferencesStorageInterface;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\PaginatedResult;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(EntityList::class)]
#[PHPUnit\UsesClass(EntityListConfig::class)]
#[PHPUnit\Group('entity-list')]
#[PHPUnit\Group('repository-method')]
final class EntityListRepositoryMethodTest extends TestCase
{
    #[PHPUnit\Test]
    public function getEntitiesPassesTheRepositoryMethodToTheDoctrineDataSource(): void
    {
        /** @var DoctrineDataSource&MockObject $dataSource */
        $dataSource = $this->createMock(DoctrineDataSource::class);
        $dataSource->method('query')->willReturn(new PaginatedResult([], 0, 1, 20));
        $dataSource->expects($this->once())
            ->method('setRepositoryMethod')
            ->with('createVisibleQueryBuilder');

        $entityList = $this->makeEntityList($dataSource);
        $entityList->repositoryMethod = 'createVisibleQueryBuilder';

        $entityList->getEntities();
    }

    #[PHPUnit\Test]
    public function getEntitiesClearsTheRepositoryMethodWhenTheListDoesNotUseOne(): void
    {
        /** @var DoctrineDataSource&MockObject $dataSource */
        $dataSource = $this->createMock(DoctrineDataSource::class);
        $dataSource->method('query')->willReturn(new PaginatedResult([], 0, 1, 20));
        $dataSource->expects($this->once())
            ->method('setRepositoryMethod')
            ->with(null);

        $this->makeEntityList($dataSource)->getEntities();
    }

    #[PHPUnit\Test]
    public function getEntitiesFailsClosedWhenTheDataSourceCannotHonourARepositoryMethod(): void
    {
        $dataSource = $this->createStub(DataSourceInterface::class);
        $entityList = $this->makeEntityList($dataSource);
        $entityList->repositoryMethod = 'createVisibleQueryBuilder';

        $this->expectException(\LogicException::class);

        $entityList->getEntities();
    }

    private function makeEntityList(DataSourceInterface $dataSource): EntityList
    {
        $registry = $this->createStub(DataSourceRegistry::class);
        $registry->method('resolve')->willReturn($dataSource);

        $entityList = new EntityList(
            permissionService: $this->createStub(EntityListPermissionService::class),
            config: new EntityListConfig(),
            dataSourceRegistry: $registry,
            batchService: $this->createStub(EntityListBatchService::class),
            preferencesStorage: $this->createStub(AdminPreferencesStorageInterface::class),
            columnService: $this->createStub(EntityListColumnService::class),
            archiveService: $this->createStub(ArchiveService::class),
            objectAuthChecker: $this->createStub(ObjectAuthorizationChecker::class),
            scopeResolver: $this->createStub(CollectionScopeResolver::class),
        );

        $entityList->entityShortClass = 'Product';
        $entityList->entityClass      = 'App\\Entity\\Product';

        return $entityList;
    }
}
