<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\FilterMetadata;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListColumnService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('entity-list')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class EntityListColumnServiceTest extends TestCase
{
    /** @var ColumnPermissionService&MockObject */
    private ColumnPermissionService $columnPermissionService;

    /** @var DataSourceInterface&MockObject */
    private DataSourceInterface $dataSource;

    private EntityListColumnService $service;

    protected function setUp(): void
    {
        $this->columnPermissionService = $this->createMock(ColumnPermissionService::class);
        $this->dataSource = $this->createMock(DataSourceInterface::class);

        $this->service = new EntityListColumnService(
            $this->columnPermissionService,
            $this->createStub(ListQueryColumnGuard::class),
        );
    }

    // --- getPermittedColumns ---

    #[PHPUnit\Test]
    public function getPermittedColumnsReturnsAllColumnsWhenNoEntityClass(): void
    {
        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
            'email' => ColumnMetadata::create('col'),
        ]);

        $this->columnPermissionService->expects($this->never())->method('getDeniedColumnsForAction');

        $result = $this->service->getPermittedColumns($this->dataSource, '');

        $this->assertSame(['id', 'name', 'email'], $result);
    }

    #[PHPUnit\Test]
    public function getPermittedColumnsFiltersDeniedColumnsForEntity(): void
    {
        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
            'email' => ColumnMetadata::create('col'),
            'secret' => ColumnMetadata::create('col'),
        ]);

        $this->columnPermissionService->expects($this->once())->method('getDeniedColumnsForAction')
            ->with('App\\Entity\\User', AdminEntityVoter::ADMIN_SHOW)
            ->willReturn(['secret']);

        $result = $this->service->getPermittedColumns($this->dataSource, 'App\\Entity\\User');

        $this->assertSame(['id', 'name', 'email'], $result);
    }

    #[PHPUnit\Test]
    public function getPermittedColumnsReturnsAllColumnsWhenNoneDenied(): void
    {
        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
        ]);

        $this->columnPermissionService->expects($this->once())->method('getDeniedColumnsForAction')
            ->with('App\\Entity\\Product', AdminEntityVoter::ADMIN_SHOW)
            ->willReturn([]);

        $result = $this->service->getPermittedColumns($this->dataSource, 'App\\Entity\\Product');

        $this->assertSame(['id', 'name'], $result);
    }

    #[PHPUnit\Test]
    public function getPermittedColumnsFiltersMultipleDeniedColumns(): void
    {
        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
            'salary' => ColumnMetadata::create('col'),
            'ssn' => ColumnMetadata::create('col'),
        ]);

        $this->columnPermissionService->method('getDeniedColumnsForAction')
            ->willReturn(['salary', 'ssn']);

        $result = $this->service->getPermittedColumns($this->dataSource, 'App\\Entity\\Employee');

        $this->assertSame(['id', 'name'], $result);
    }

    // --- getPermittedFilters ---

    #[PHPUnit\Test]
    public function getPermittedFiltersReturnsAllFiltersWhenNoEntityClass(): void
    {
        $nameFilter = FilterMetadata::text('name');
        $emailFilter = FilterMetadata::text('email');

        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
            'email' => ColumnMetadata::create('col'),
        ]);
        $this->dataSource->method('getFilters')->willReturn([
            'name' => $nameFilter,
            'email' => $emailFilter,
        ]);

        $this->columnPermissionService->expects($this->never())->method('getDeniedColumnsForAction');

        $result = $this->service->getPermittedFilters($this->dataSource, '');

        $this->assertCount(2, $result);
        $this->assertArrayHasKey('name', $result);
        $this->assertArrayHasKey('email', $result);
        $this->assertSame($nameFilter->toArray(), $result['name']);
    }

    #[PHPUnit\Test]
    public function getPermittedFiltersExcludesDeniedColumnFilters(): void
    {
        $nameFilter = FilterMetadata::text('name');
        $secretFilter = FilterMetadata::text('secret');

        $this->dataSource->method('getColumns')->willReturn([
            'id' => ColumnMetadata::create('col'),
            'name' => ColumnMetadata::create('col'),
            'secret' => ColumnMetadata::create('col'),
        ]);
        $this->dataSource->method('getFilters')->willReturn([
            'name' => $nameFilter,
            'secret' => $secretFilter,
        ]);

        $this->columnPermissionService->expects($this->once())->method('getDeniedColumnsForAction')
            ->with('App\\Entity\\User', AdminEntityVoter::ADMIN_SHOW)
            ->willReturn(['secret']);

        $result = $this->service->getPermittedFilters($this->dataSource, 'App\\Entity\\User');

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('name', $result);
        $this->assertArrayNotHasKey('secret', $result);
    }

    #[PHPUnit\Test]
    public function getPermittedFiltersReturnsEmptyWhenAllFiltersDenied(): void
    {
        $secretFilter = FilterMetadata::text('secret');

        $this->dataSource->method('getColumns')->willReturn([
            'secret' => ColumnMetadata::create('col'),
        ]);
        $this->dataSource->method('getFilters')->willReturn([
            'secret' => $secretFilter,
        ]);

        $this->columnPermissionService->method('getDeniedColumnsForAction')
            ->willReturn(['secret']);

        $result = $this->service->getPermittedFilters($this->dataSource, 'App\\Entity\\User');

        $this->assertSame([], $result);
    }

    #[PHPUnit\Test]
    public function getPermittedFiltersConvertsFilterMetadataToArray(): void
    {
        $filter = FilterMetadata::number('price', operator: '>');

        $this->dataSource->method('getColumns')->willReturn([
            'price' => ColumnMetadata::create('col'),
        ]);
        $this->dataSource->method('getFilters')->willReturn([
            'price' => $filter,
        ]);

        $this->columnPermissionService->method('getDeniedColumnsForAction')->willReturn([]);

        $result = $this->service->getPermittedFilters($this->dataSource, 'App\\Entity\\Product');

        $this->assertSame($filter->toArray(), $result['price']);
    }
}
