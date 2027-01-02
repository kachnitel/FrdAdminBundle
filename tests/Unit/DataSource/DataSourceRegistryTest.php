<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\DataSourceProviderInterface;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSourceFactory;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(DataSourceRegistry::class)]
#[PHPUnit\Group('data-source')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class DataSourceRegistryTest extends TestCase
{
    /** @var DoctrineDataSourceFactory&MockObject */
    private DoctrineDataSourceFactory $doctrineFactory;

    protected function setUp(): void
    {
        $this->doctrineFactory = $this->createMock(DoctrineDataSourceFactory::class);
    }

    public function testAllReturnsEmptyArrayWhenNoDataSources(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertSame([], $registry->all());
    }

    public function testAllReturnsDoctrineDataSources(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('Product', $result);
        $this->assertSame($doctrineDs, $result['Product']);
    }

    public function testAllReturnsDataSourcesFromProviders(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $providerDs = $this->createMock(DataSourceInterface::class);
        $providerDs->method('getIdentifier')->willReturn('AuditLog');

        $provider = $this->createMock(DataSourceProviderInterface::class);
        $provider->method('getDataSources')->willReturn([$providerDs]);

        $registry = new DataSourceRegistry([], [$provider], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('AuditLog', $result);
        $this->assertSame($providerDs, $result['AuditLog']);
    }

    public function testAllReturnsCustomDataSources(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $customDs = $this->createMock(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('CustomSource');

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('CustomSource', $result);
        $this->assertSame($customDs, $result['CustomSource']);
    }

    public function testAllMergesAllSourceTypes(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $providerDs = $this->createMock(DataSourceInterface::class);
        $providerDs->method('getIdentifier')->willReturn('AuditLog');

        $provider = $this->createMock(DataSourceProviderInterface::class);
        $provider->method('getDataSources')->willReturn([$providerDs]);

        $customDs = $this->createMock(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('CustomSource');

        $registry = new DataSourceRegistry([$customDs], [$provider], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(3, $result);
        $this->assertArrayHasKey('Product', $result);
        $this->assertArrayHasKey('AuditLog', $result);
        $this->assertArrayHasKey('CustomSource', $result);
    }

    public function testCustomDataSourceCannotUseAnAdminEntityIdentifier(): void
    {
        $this->stubDoctrineProduct();

        $customDs = $this->createStub(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('Product');

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf(
            'Data source %s uses the identifier "Product", which belongs to the #[Admin] entity App\\Entity\\Product.',
            $customDs::class,
        ));
        $registry->all();
    }

    public function testProvidedDataSourceCannotUseAnAdminEntityIdentifier(): void
    {
        $this->stubDoctrineProduct();

        $providerDs = $this->createStub(DataSourceInterface::class);
        $providerDs->method('getIdentifier')->willReturn('Product');

        $provider = $this->createStub(DataSourceProviderInterface::class);
        $provider->method('getDataSources')->willReturn([$providerDs]);

        $registry = new DataSourceRegistry([], [$provider], $this->doctrineFactory);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('uses the identifier "Product"');
        $registry->all();
    }

    public function testIdentifierClashIsReportedOnEveryCall(): void
    {
        $this->stubDoctrineProduct();

        $customDs = $this->createStub(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('Product');

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        try {
            $registry->all();
            $this->fail('Expected the first call to throw.');
        } catch (\LogicException) {
        }

        // A half-built registry must not be cached.
        $this->expectException(\LogicException::class);
        $registry->all();
    }

    public function testCustomDataSourcesOverrideProviderOnes(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $providerDs = $this->createMock(DataSourceInterface::class);
        $providerDs->method('getIdentifier')->willReturn('AuditLog');

        $provider = $this->createMock(DataSourceProviderInterface::class);
        $provider->method('getDataSources')->willReturn([$providerDs]);

        $customDs = $this->createMock(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('AuditLog'); // Same identifier

        $registry = new DataSourceRegistry([$customDs], [$provider], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(1, $result);
        $this->assertSame($customDs, $result['AuditLog']); // Custom wins
    }

    public function testAllCachesResults(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->expects($this->once())
            ->method('createAll')
            ->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        // Call multiple times
        $registry->all();
        $registry->all();
        $registry->all();

        // Factory should only be called once (cached)
    }

    public function testGetReturnsDataSourceByIdentifier(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $result = $registry->get('Product');

        $this->assertSame($doctrineDs, $result);
    }

    public function testGetReturnsNullForNonExistentIdentifier(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertNotInstanceOf(\Kachnitel\DataSourceContracts\DataSourceInterface::class, $registry->get('NonExistent'));
    }

    public function testHasReturnsTrueForExistingIdentifier(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertTrue($registry->has('Product'));
    }

    public function testHasReturnsFalseForNonExistentIdentifier(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertFalse($registry->has('NonExistent'));
    }

    public function testGetIdentifiersReturnsAllKeys(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $customDs = $this->createMock(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('CustomSource');

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        $identifiers = $registry->getIdentifiers();

        $this->assertCount(2, $identifiers);
        $this->assertContains('Product', $identifiers);
        $this->assertContains('CustomSource', $identifiers);
    }

    public function testClearCacheResetsCache(): void
    {
        $doctrineDs1 = $this->createMock(DoctrineDataSource::class);
        $doctrineDs1->method('getIdentifier')->willReturn('Product');

        $doctrineDs2 = $this->createMock(DoctrineDataSource::class);
        $doctrineDs2->method('getIdentifier')->willReturn('Category');

        $this->doctrineFactory->expects($this->exactly(2))
            ->method('createAll')
            ->willReturnOnConsecutiveCalls([$doctrineDs1], [$doctrineDs2]);

        $this->doctrineFactory->expects($this->once())
            ->method('clearCache');

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        // First call - gets Product
        $this->assertArrayHasKey('Product', $registry->all());

        // Clear cache
        $registry->clearCache();

        // Second call - gets Category
        $this->assertArrayHasKey('Category', $registry->all());
    }

    public function testResolveByDataSourceId(): void
    {
        $dataSource = $this->createMock(DataSourceInterface::class);
        $dataSource->method('getIdentifier')->willReturn('custom-source');

        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([$dataSource], [], $this->doctrineFactory);

        $this->assertSame($dataSource, $registry->resolve('custom-source', '', ''));
    }

    public function testResolveByDataSourceIdThrowsWhenNotFound(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Data source "missing" not found.');
        $registry->resolve('missing', '', '');
    }

    public function testResolveByEntityShortClass(): void
    {
        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertSame($doctrineDs, $registry->resolve(null, 'Product', ''));
    }

    public function testResolveByEntityShortClassRejectsANonDoctrineSource(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $customDs = $this->createStub(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('Product');

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Use dataSourceId="Product" instead.');
        $registry->resolve(null, 'Product', 'App\Entity\Product');
    }

    public function testResolveByEntityClassFallback(): void
    {
        $doctrineDs = $this->createStub(DoctrineDataSource::class);

        $this->doctrineFactory->method('createAll')->willReturn([]);
        $this->doctrineFactory->expects($this->once())->method('createForClass')
            ->with('App\Entity\Product')
            ->willReturn($doctrineDs);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->assertSame($doctrineDs, $registry->resolve(null, 'UnknownShort', 'App\Entity\Product'));
    }

    public function testResolveThrowsWhenNothingConfigured(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $registry = new DataSourceRegistry([], [], $this->doctrineFactory);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No data source or entity class configured.');
        $registry->resolve(null, '', '');
    }

    public function testResolveDataSourceIdTakesPriorityOverEntityShortClass(): void
    {
        $customDs = $this->createMock(DataSourceInterface::class);
        $customDs->method('getIdentifier')->willReturn('custom-source');

        $doctrineDs = $this->createMock(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);

        $registry = new DataSourceRegistry([$customDs], [], $this->doctrineFactory);

        $this->assertSame($customDs, $registry->resolve('custom-source', 'Product', 'App\Entity\Product'));
    }

    public function testMultipleProvidersAreMerged(): void
    {
        $this->doctrineFactory->method('createAll')->willReturn([]);

        $ds1 = $this->createMock(DataSourceInterface::class);
        $ds1->method('getIdentifier')->willReturn('AuditLog1');

        $ds2 = $this->createMock(DataSourceInterface::class);
        $ds2->method('getIdentifier')->willReturn('AuditLog2');

        $provider1 = $this->createMock(DataSourceProviderInterface::class);
        $provider1->method('getDataSources')->willReturn([$ds1]);

        $provider2 = $this->createMock(DataSourceProviderInterface::class);
        $provider2->method('getDataSources')->willReturn([$ds2]);

        $registry = new DataSourceRegistry([], [$provider1, $provider2], $this->doctrineFactory);

        $result = $registry->all();

        $this->assertCount(2, $result);
        $this->assertArrayHasKey('AuditLog1', $result);
        $this->assertArrayHasKey('AuditLog2', $result);
    }

    public function testEntitySourceIsAvailableWhileSourcesAreBeingCollected(): void
    {
        $this->stubDoctrineProduct();
        $seen = null;
        $registry = $this->registryWithReentrantProvider(
            static function (DataSourceRegistry $registry) use (&$seen): void {
                $seen = $registry->get('Product');
            },
        );

        $all = $registry->all();

        $this->assertSame($all['Product'], $seen);
    }

    public function testOtherIdentifiersAreRejectedWhileSourcesAreBeingCollected(): void
    {
        $this->stubDoctrineProduct();
        $registry = $this->registryWithReentrantProvider(
            static function (DataSourceRegistry $registry): void {
                $registry->get('AuditLog');
            },
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('while data sources are still being collected');
        $registry->all();
    }

    public function testListingAllSourcesIsRejectedWhileTheyAreBeingCollected(): void
    {
        $this->stubDoctrineProduct();
        $registry = $this->registryWithReentrantProvider(
            static function (DataSourceRegistry $registry): void {
                $registry->all();
            },
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('while data sources are still being collected');
        $registry->all();
    }

    public function testSourcesCanBeCollectedAgainAfterAProviderFails(): void
    {
        $this->stubDoctrineProduct();
        $provider = $this->createStub(DataSourceProviderInterface::class);
        $calls = 0;
        $provider->method('getDataSources')->willReturnCallback(static function () use (&$calls): array {
            if (++$calls === 1) {
                throw new \RuntimeException('Temporary failure.');
            }

            return [];
        });
        $registry = new DataSourceRegistry([], [$provider], $this->doctrineFactory);

        try {
            $registry->all();
            $this->fail('Expected the first call to throw.');
        } catch (\RuntimeException) {
        }

        $this->assertArrayHasKey('Product', $registry->all());
    }

    /**
     * A provider that calls back into the registry once, as a permission check would.
     *
     * @param \Closure(DataSourceRegistry): void $callback
     */
    private function registryWithReentrantProvider(\Closure $callback): DataSourceRegistry
    {
        $provider = $this->createStub(DataSourceProviderInterface::class);
        $registry = new DataSourceRegistry([], [$provider], $this->doctrineFactory);
        $entered = false;
        $provider->method('getDataSources')->willReturnCallback(
            static function () use ($callback, $registry, &$entered): array {
                if (!$entered) {
                    $entered = true;
                    $callback($registry);
                }

                return [];
            },
        );

        return $registry;
    }

    private function stubDoctrineProduct(): void
    {
        $doctrineDs = $this->createStub(DoctrineDataSource::class);
        $doctrineDs->method('getIdentifier')->willReturn('Product');
        $doctrineDs->method('getEntityClass')->willReturn('App\\Entity\\Product');

        $this->doctrineFactory->method('createAll')->willReturn([$doctrineDs]);
    }
}
