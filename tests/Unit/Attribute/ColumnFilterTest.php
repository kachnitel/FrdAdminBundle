<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Attribute;

use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

final class ColumnFilterTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $filter = new ColumnFilter();

        $this->assertNull($filter->type);
        $this->assertTrue($filter->enabled);
        $this->assertNull($filter->label);
        $this->assertEmpty($filter->searchFields);
        $this->assertNull($filter->operator);
        $this->assertTrue($filter->showAllOption);
        $this->assertNull($filter->placeholder);
        $this->assertNull($filter->priority);
        $this->assertTrue($filter->excludeFromGlobalSearch);
    }

    /**
     * Every constructor argument given must be exposed unchanged on the attribute.
     *
     * @param array<string, mixed> $arguments
     */
    #[PHPUnit\DataProvider('filterConfigurationProvider')]
    public function testFilterConfiguration(array $arguments): void
    {
        $filter = new ColumnFilter(...$arguments); // @phpstan-ignore argument.type

        foreach ($arguments as $property => $value) {
            $this->assertSame($value, $filter->{$property}, sprintf('Unexpected value for "%s"', $property));
        }
    }

    /** @return \Iterator<string, array{array<string, mixed>}> */
    public static function filterConfigurationProvider(): \Iterator
    {
        yield 'text' => [['type' => ColumnFilter::TYPE_TEXT, 'placeholder' => 'Search by name...']];
        yield 'number' => [['type' => ColumnFilter::TYPE_NUMBER, 'operator' => '>=']];
        yield 'date' => [['type' => ColumnFilter::TYPE_DATE, 'label' => 'Created Date']];
        yield 'enum' => [['type' => ColumnFilter::TYPE_ENUM, 'showAllOption' => false]];
        yield 'relation' => [['type' => ColumnFilter::TYPE_RELATION, 'searchFields' => ['name', 'email', 'phone']]];
        yield 'disabled' => [['enabled' => false]];
        yield 'priority' => [['priority' => 1]];
    }

    public function testFullConfiguration(): void
    {
        $filter = new ColumnFilter(
            type: ColumnFilter::TYPE_TEXT,
            enabled: true,
            label: 'Product Name',
            searchFields: ['name', 'sku'],
            operator: 'LIKE',
            showAllOption: true,
            placeholder: 'Search products...',
            priority: 10
        );

        $this->assertSame(ColumnFilter::TYPE_TEXT, $filter->type);
        $this->assertTrue($filter->enabled);
        $this->assertSame('Product Name', $filter->label);
        $this->assertSame(['name', 'sku'], $filter->searchFields);
        $this->assertSame('LIKE', $filter->operator);
        $this->assertTrue($filter->showAllOption);
        $this->assertSame('Search products...', $filter->placeholder);
        $this->assertSame(10, $filter->priority);
    }

    #[PHPUnit\DataProvider('multipleProvider')]
    public function testMultipleProperty(?bool $argument, bool $expected): void
    {
        $filter = null === $argument ? new ColumnFilter() : new ColumnFilter(multiple: $argument);

        $this->assertSame($expected, $filter->multiple);
    }

    /** @return \Iterator<string, array{?bool, bool}> */
    public static function multipleProvider(): \Iterator
    {
        yield 'default is false' => [null, false];
        yield 'explicit true' => [true, true];
    }

    public function testMultipleEnumConfiguration(): void
    {
        $filter = new ColumnFilter(
            type: ColumnFilter::TYPE_ENUM,
            multiple: true,
            showAllOption: false
        );

        $this->assertSame(ColumnFilter::TYPE_ENUM, $filter->type);
        $this->assertTrue($filter->multiple);
        $this->assertFalse($filter->showAllOption);
    }

    public function testCollectionFilterConfiguration(): void
    {
        $filter = new ColumnFilter(
            type: ColumnFilter::TYPE_COLLECTION,
            searchFields: ['name', 'display'],
            label: 'Tags'
        );

        $this->assertSame(ColumnFilter::TYPE_COLLECTION, $filter->type);
        $this->assertSame(['name', 'display'], $filter->searchFields);
        $this->assertSame('Tags', $filter->label);
        $this->assertTrue($filter->excludeFromGlobalSearch);
    }

    public function testCollectionFilterWithGlobalSearchEnabled(): void
    {
        $filter = new ColumnFilter(
            type: ColumnFilter::TYPE_COLLECTION,
            searchFields: ['name'],
            excludeFromGlobalSearch: false
        );

        $this->assertSame(ColumnFilter::TYPE_COLLECTION, $filter->type);
        $this->assertFalse($filter->excludeFromGlobalSearch);
    }

    public function testTypeCollectionConstantExists(): void
    {
        $this->assertSame('collection', ColumnFilter::TYPE_COLLECTION); // @phpstan-ignore method.alreadyNarrowedType
    }
}
