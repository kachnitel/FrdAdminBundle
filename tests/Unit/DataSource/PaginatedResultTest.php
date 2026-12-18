<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\DataSourceContracts\PaginatedResult;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('paginated-result')]
final class PaginatedResultTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $items = [new \stdClass(), new \stdClass()];
        $result = new PaginatedResult($items, 100, 2, 20);

        $this->assertSame($items, $result->items);
        $this->assertSame(100, $result->totalItems);
        $this->assertSame(2, $result->currentPage);
        $this->assertSame(20, $result->itemsPerPage);
    }

    #[PHPUnit\DataProvider('totalPagesProvider')]
    public function testGetTotalPages(int $totalItems, int $itemsPerPage, int $expected): void
    {
        $result = new PaginatedResult([], $totalItems, 1, $itemsPerPage);

        $this->assertSame($expected, $result->getTotalPages());
    }

    /** @return \Iterator<string, array{int, int, int}> */
    public static function totalPagesProvider(): \Iterator
    {
        yield 'multiple pages' => [100, 20, 5];
        yield 'partial last page' => [95, 20, 5];
        yield 'exact division' => [60, 20, 3];
        yield 'zero items' => [0, 20, 0];
        yield 'single page' => [15, 20, 1];
    }

    #[PHPUnit\DataProvider('hasNextPageProvider')]
    public function testHasNextPage(int $totalItems, int $currentPage, bool $expected): void
    {
        $result = new PaginatedResult([], $totalItems, $currentPage, 20);

        $this->assertSame($expected, $result->hasNextPage());
    }

    /** @return \Iterator<string, array{int, int, bool}> */
    public static function hasNextPageProvider(): \Iterator
    {
        yield 'more pages exist' => [100, 2, true];
        yield 'last page' => [100, 5, false];
        yield 'zero items' => [0, 1, false];
    }

    #[PHPUnit\DataProvider('hasPreviousPageProvider')]
    public function testHasPreviousPage(int $currentPage, bool $expected): void
    {
        $result = new PaginatedResult([], 100, $currentPage, 20);

        $this->assertSame($expected, $result->hasPreviousPage());
    }

    /** @return \Iterator<string, array{int, bool}> */
    public static function hasPreviousPageProvider(): \Iterator
    {
        yield 'not on first page' => [2, true];
        yield 'first page' => [1, false];
    }

    #[PHPUnit\DataProvider('startItemProvider')]
    public function testGetStartItem(int $totalItems, int $currentPage, int $expected): void
    {
        $result = new PaginatedResult([], $totalItems, $currentPage, 20);

        $this->assertSame($expected, $result->getStartItem());
    }

    /** @return \Iterator<string, array{int, int, int}> */
    public static function startItemProvider(): \Iterator
    {
        yield 'first page' => [100, 1, 1];
        yield 'second page' => [100, 2, 21];
        yield 'zero items' => [0, 1, 0];
    }

    #[PHPUnit\DataProvider('endItemProvider')]
    public function testGetEndItem(int $totalItems, int $currentPage, int $expected): void
    {
        $result = new PaginatedResult([], $totalItems, $currentPage, 20);

        $this->assertSame($expected, $result->getEndItem());
    }

    /** @return \Iterator<string, array{int, int, int}> */
    public static function endItemProvider(): \Iterator
    {
        yield 'first page' => [100, 1, 20];
        yield 'last page' => [95, 5, 95];
        yield 'zero items' => [0, 1, 0];
    }

    public function testToPaginationInfo(): void
    {
        $result = new PaginatedResult([], 100, 2, 20);
        $paginationInfo = $result->toPaginationInfo();

        $this->assertSame(100, $paginationInfo->totalItems);
        $this->assertSame(2, $paginationInfo->currentPage);
        $this->assertSame(20, $paginationInfo->itemsPerPage);
    }

    public function testFromQueryResult(): void
    {
        $entities = [new \stdClass(), new \stdClass()];
        $queryResult = [
            'entities' => $entities,
            'total' => 50,
            'page' => 3,
        ];

        $result = PaginatedResult::fromQueryResult($queryResult, 10);

        $this->assertSame($entities, $result->items);
        $this->assertSame(50, $result->totalItems);
        $this->assertSame(3, $result->currentPage);
        $this->assertSame(10, $result->itemsPerPage);
    }
}
