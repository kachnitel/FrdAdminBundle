<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\DataSource;

use Kachnitel\AdminBundle\DataSource\DoctrineRelatedColumnProvider;
use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnAttributeProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnTypeMapper;
use Kachnitel\AdminBundle\DataSource\DoctrineCustomColumnProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\DataSource\DoctrineFilterConverter;
use Kachnitel\AdminBundle\DataSource\DoctrineItemValueResolver;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(DoctrineDataSource::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\Group('repository-method')]
final class DoctrineDataSourceRepositoryMethodTest extends TestCase
{
    /** @var list<?string> */
    private array $seenMethods = [];

    #[PHPUnit\Test]
    public function queryForwardsTheRepositoryMethodToTheQueryService(): void
    {
        $dataSource = $this->makeDataSource();
        $dataSource->setRepositoryMethod('createVisibleQueryBuilder');

        $this->runQuery($dataSource);

        $this->assertSame(['createVisibleQueryBuilder'], $this->seenMethods);
    }

    #[PHPUnit\Test]
    public function queryConsumesTheRepositoryMethodSoItCannotLeakIntoTheNextQuery(): void
    {
        $dataSource = $this->makeDataSource();
        $dataSource->setRepositoryMethod('createVisibleQueryBuilder');

        $this->runQuery($dataSource);
        $this->runQuery($dataSource);

        $this->assertSame(['createVisibleQueryBuilder', null], $this->seenMethods);
    }

    #[PHPUnit\Test]
    public function unsetRepositoryMethodPassesNull(): void
    {
        $dataSource = $this->makeDataSource();

        $this->runQuery($dataSource);

        $this->assertSame([null], $this->seenMethods);
    }

    #[PHPUnit\Test]
    public function settingNullClearsAPreviouslySetRepositoryMethod(): void
    {
        $dataSource = $this->makeDataSource();
        $dataSource->setRepositoryMethod('createVisibleQueryBuilder');
        $dataSource->setRepositoryMethod(null);

        $this->runQuery($dataSource);

        $this->assertSame([null], $this->seenMethods);
    }

    private function runQuery(DoctrineDataSource $dataSource): void
    {
        $dataSource->query('', [], 'id', 'DESC', 1, 20);
    }

    private function makeDataSource(): DoctrineDataSource
    {
        $queryService = $this->createStub(EntityListQueryService::class);
        $queryService->method('getEntities')->willReturnCallback(
            function (string $entityClass, ?string $repositoryMethod): array {
                $this->seenMethods[] = $repositoryMethod;

                return ['entities' => [], 'total' => 0, 'page' => 1];
            }
        );

        return new DoctrineDataSource(
            entityClass: \stdClass::class,
            adminAttribute: new Admin(),
            em: $this->createStub(EntityManagerInterface::class),
            queryService: $queryService,
            filterMetadataProvider: $this->createStub(FilterMetadataProvider::class),
            customColumnProvider: $this->createStub(DoctrineCustomColumnProvider::class),
            columnAttributeProvider: $this->createStub(DoctrineColumnAttributeProvider::class),
            columnTypeMapper: $this->createStub(DoctrineColumnTypeMapper::class),
            filterConverter: $this->createStub(DoctrineFilterConverter::class),
            itemValueResolver: $this->createStub(DoctrineItemValueResolver::class),
            relatedColumns: $this->createStub(DoctrineRelatedColumnProvider::class),
        );
    }
}
