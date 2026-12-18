<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\DataSourceContracts\FilterEnumOptions;
use Kachnitel\DataSourceContracts\FilterMetadata;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

final class FilterMetadataTest extends TestCase
{
    public function testConstructorDefaults(): void
    {
        $filter = new FilterMetadata(name: 'testFilter');

        $this->assertSame('testFilter', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_TEXT, $filter->type);
        $this->assertNull($filter->label);
        $this->assertNull($filter->placeholder);
        $this->assertSame('=', $filter->operator);
        $this->assertNull($filter->getOptions());
        $this->assertNull($filter->getEnumClass());
        $this->assertTrue($filter->getShowAllOption());
        $this->assertNull($filter->searchFields);
        $this->assertSame(999, $filter->priority);
        $this->assertTrue($filter->enabled);
    }

    public function testConstructorWithAllParameters(): void
    {
        $filter = new FilterMetadata(
            name: 'status',
            type: ColumnFilter::TYPE_ENUM,
            label: 'Status',
            placeholder: 'Select status',
            operator: '=',
            enumOptions: new FilterEnumOptions(values: ['active', 'inactive'], showAllOption: false),
            searchFields: null,
            priority: 10,
            enabled: true
        );

        $this->assertSame('status', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_ENUM, $filter->type);
        $this->assertSame('Status', $filter->label);
        $this->assertSame('Select status', $filter->placeholder);
        $this->assertSame('=', $filter->operator);
        $this->assertSame(['active', 'inactive'], $filter->getOptions());
        $this->assertFalse($filter->getShowAllOption());
        $this->assertSame(10, $filter->priority);
    }

    /**
     * @param \Closure(): FilterMetadata $factory
     */
    #[PHPUnit\DataProvider('simpleFactoryProvider')]
    public function testSimpleFactory(
        \Closure $factory,
        string $expectedName,
        string $expectedType,
        string $expectedLabel,
        string $expectedOperator,
        int $expectedPriority,
    ): void {
        $filter = $factory();

        $this->assertSame($expectedName, $filter->name);
        $this->assertSame($expectedType, $filter->type);
        $this->assertSame($expectedLabel, $filter->label);
        $this->assertSame($expectedOperator, $filter->operator);
        $this->assertSame($expectedPriority, $filter->priority);
    }

    /** @return \Iterator<string, array{\Closure, string, string, string, string, int}> */
    public static function simpleFactoryProvider(): \Iterator
    {
        yield 'text' => [
            static fn (): FilterMetadata => FilterMetadata::text(name: 'name', label: 'Name', placeholder: 'Search...', priority: 5),
            'name', ColumnFilter::TYPE_TEXT, 'Name', 'LIKE', 5,
        ];
        yield 'number' => [
            static fn (): FilterMetadata => FilterMetadata::number(name: 'quantity', label: 'Quantity', operator: '>=', priority: 10),
            'quantity', ColumnFilter::TYPE_NUMBER, 'Quantity', '>=', 10,
        ];
        yield 'date' => [
            static fn (): FilterMetadata => FilterMetadata::date(name: 'createdAt', label: 'Created At', operator: '<=', priority: 20),
            'createdAt', ColumnFilter::TYPE_DATE, 'Created At', '<=', 20,
        ];
        yield 'dateRange' => [
            static fn (): FilterMetadata => FilterMetadata::dateRange(name: 'dateRange', label: 'Date Range', priority: 15),
            'dateRange', ColumnFilter::TYPE_DATERANGE, 'Date Range', 'BETWEEN', 15,
        ];
    }

    public function testTextFactoryPlaceholder(): void
    {
        $filter = FilterMetadata::text(name: 'name', placeholder: 'Search...');

        $this->assertSame('Search...', $filter->placeholder);
    }

    public function testTextFactoryWithDefaults(): void
    {
        $filter = FilterMetadata::text(name: 'createdBy');

        $this->assertSame('createdBy', $filter->name);
        $this->assertSame('Created by', $filter->label);
        $this->assertNull($filter->placeholder);
        $this->assertSame(999, $filter->priority);
    }

    /**
     * @param \Closure(): FilterMetadata $factory
     */
    #[PHPUnit\DataProvider('operatorDefaultsProvider')]
    public function testFactoryDefaultOperatorAndLabel(\Closure $factory, string $expectedOperator, string $expectedLabel): void
    {
        $filter = $factory();

        $this->assertSame($expectedOperator, $filter->operator);
        $this->assertSame($expectedLabel, $filter->label);
    }

    /** @return \Iterator<string, array{\Closure, string, string}> */
    public static function operatorDefaultsProvider(): \Iterator
    {
        yield 'number' => [static fn (): FilterMetadata => FilterMetadata::number(name: 'price'), '=', 'Price'];
        yield 'date' => [static fn (): FilterMetadata => FilterMetadata::date(name: 'updatedAt'), 'BETWEEN', 'Updated at'];
    }

    public function testEnumFactory(): void
    {
        $options = ['pending', 'approved', 'rejected'];
        $filter = FilterMetadata::enum(
            name: 'status',
            options: $options,
            label: 'Status',
            showAllOption: false,
            priority: 5
        );

        $this->assertSame('status', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_ENUM, $filter->type);
        $this->assertSame('Status', $filter->label);
        $this->assertSame('=', $filter->operator);
        $this->assertSame($options, $filter->getOptions());
        $this->assertFalse($filter->getShowAllOption());
        $this->assertSame(5, $filter->priority);
    }

    public function testEnumFactoryDefaults(): void
    {
        $filter = FilterMetadata::enum(name: 'type', options: ['a', 'b']);

        $this->assertTrue($filter->getShowAllOption());
        $this->assertSame('Type', $filter->label);
    }

    public function testEnumClassFactory(): void
    {
        $filter = FilterMetadata::enumClass(
            name: 'status',
            enumClass: 'App\\Enum\\Status', // @phpstan-ignore argument.type
            label: 'Status',
            showAllOption: true,
            priority: 10
        );

        $this->assertSame('status', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_ENUM, $filter->type);
        $this->assertSame('App\\Enum\\Status', $filter->getEnumClass());
        $this->assertTrue($filter->getShowAllOption());
    }

    public function testBooleanFactory(): void
    {
        $filter = FilterMetadata::boolean(
            name: 'isActive',
            label: 'Is Active',
            showAllOption: false,
            priority: 25
        );

        $this->assertSame('isActive', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_BOOLEAN, $filter->type);
        $this->assertSame('Is Active', $filter->label);
        $this->assertSame('=', $filter->operator);
        $this->assertFalse($filter->getShowAllOption());
        $this->assertSame(25, $filter->priority);
    }

    public function testBooleanFactoryDefaults(): void
    {
        $filter = FilterMetadata::boolean(name: 'enabled');

        $this->assertTrue($filter->getShowAllOption());
        $this->assertSame('Enabled', $filter->label);
    }

    public function testToArrayBasic(): void
    {
        $filter = FilterMetadata::text(name: 'name', label: 'Name');
        $array = $filter->toArray();

        $this->assertSame('name', $array['property']);
        $this->assertSame('Name', $array['label']);
        $this->assertSame(ColumnFilter::TYPE_TEXT, $array['type']);
        $this->assertSame('LIKE', $array['operator']);
        $this->assertTrue($array['enabled']);
        $this->assertSame(999, $array['priority']);
    }

    public function testToArrayWithPlaceholder(): void
    {
        $filter = FilterMetadata::text(name: 'search', placeholder: 'Type to search...');
        $array = $filter->toArray();

        $this->assertArrayHasKey('placeholder', $array);
        $this->assertSame('Type to search...', $array['placeholder']);
    }

    public function testToArrayWithOptions(): void
    {
        $filter = FilterMetadata::enum(name: 'status', options: ['a', 'b', 'c']);
        $array = $filter->toArray();

        $this->assertArrayHasKey('options', $array);
        $this->assertSame(['a', 'b', 'c'], $array['options']);
    }

    public function testToArrayWithEnumClass(): void
    {
        // @phpstan-ignore-next-line (intentionally testing with non-existent enum)
        $filter = FilterMetadata::enumClass(name: 'status', enumClass: 'App\\Enum\\Status');
        $array = $filter->toArray();

        $this->assertArrayHasKey('enumClass', $array);
        $this->assertSame('App\\Enum\\Status', $array['enumClass']);
    }

    #[PHPUnit\DataProvider('booleanFlagProvider')]
    public function testToArrayIncludesShowAllOptionOnlyWhenFalse(bool $showAllOption, bool $expectedPresent): void
    {
        $array = FilterMetadata::boolean(name: 'active', showAllOption: $showAllOption)->toArray();

        $this->assertSame($expectedPresent, array_key_exists('showAllOption', $array));
        if ($expectedPresent) {
            $this->assertFalse($array['showAllOption']);
        }
    }

    /** @return \Iterator<string, array{bool, bool}> */
    public static function booleanFlagProvider(): \Iterator
    {
        yield 'false is included' => [false, true];
        yield 'true (default) is omitted' => [true, false];
    }

    public function testToArrayWithSearchFields(): void
    {
        $filter = new FilterMetadata(
            name: 'relation',
            searchFields: ['name', 'email']
        );
        $array = $filter->toArray();

        $this->assertArrayHasKey('searchFields', $array);
        $this->assertSame(['name', 'email'], $array['searchFields']);
    }

    #[PHPUnit\DataProvider('humanizeProvider')]
    public function testHumanizeConvertsPropertyNames(string $input, string $expected): void
    {
        $filter = FilterMetadata::text(name: $input);

        $this->assertSame($expected, $filter->toArray()['label']);
    }

    /** @return \Iterator<string, array{string, string}> */
    public static function humanizeProvider(): \Iterator
    {
        yield 'single word' => ['name', 'Name'];
        yield 'camelCase' => ['createdAt', 'Created at'];
        yield 'multi-word camelCase' => ['updatedByUser', 'Updated by user'];
        yield 'is-prefix' => ['isActive', 'Is active'];
        yield 'consecutive capitals (edge case)' => ['XMLParser', 'X m l parser'];
    }

    public function testReadonlyClass(): void
    {
        $filter = new FilterMetadata(name: 'test');

        $reflection = new \ReflectionClass($filter);
        $this->assertTrue($reflection->isReadOnly());
    }

    public function testIsMultipleDefaultsFalse(): void
    {
        $filter = FilterMetadata::enum(name: 'status', options: ['a', 'b']);

        $this->assertFalse($filter->isMultiple());
    }

    /**
     * @param \Closure(bool): FilterMetadata $factory
     */
    #[PHPUnit\DataProvider('enumMultipleProvider')]
    public function testEnumFactoriesMapMultipleToOperator(\Closure $factory, bool $multiple, string $expectedOperator): void
    {
        $filter = $factory($multiple);

        $this->assertSame($multiple, $filter->isMultiple());
        $this->assertSame($expectedOperator, $filter->operator);
    }

    /** @return \Iterator<string, array{\Closure, bool, string}> */
    public static function enumMultipleProvider(): \Iterator
    {
        $enum = static fn (bool $multiple): FilterMetadata => FilterMetadata::enum(name: 'status', options: ['a', 'b'], multiple: $multiple);
        $enumClass = static fn (bool $multiple): FilterMetadata => FilterMetadata::enumClass(
            name: 'status',
            enumClass: 'App\\Enum\\Status', // @phpstan-ignore argument.type
            multiple: $multiple
        );

        yield 'enum multiple' => [$enum, true, 'IN'];
        yield 'enum single' => [$enum, false, '='];
        yield 'enumClass multiple' => [$enumClass, true, 'IN'];
        yield 'enumClass single' => [$enumClass, false, '='];
    }

    #[PHPUnit\DataProvider('multipleFlagProvider')]
    public function testToArrayIncludesMultipleOnlyWhenTrue(bool $multiple, bool $expectedPresent): void
    {
        $array = FilterMetadata::enum(name: 'status', options: ['a', 'b'], multiple: $multiple)->toArray();

        $this->assertSame($expectedPresent, array_key_exists('multiple', $array));
        if ($expectedPresent) {
            $this->assertTrue($array['multiple']);
        }
    }

    /** @return \Iterator<string, array{bool, bool}> */
    public static function multipleFlagProvider(): \Iterator
    {
        yield 'true is included' => [true, true];
        yield 'false (default) is omitted' => [false, false];
    }

    public function testCollectionFactory(): void
    {
        $filter = FilterMetadata::collection(
            name: 'tags',
            searchFields: ['name', 'display'],
            label: 'Tags',
            excludeFromGlobalSearch: true,
            priority: 15
        );

        $this->assertSame('tags', $filter->name);
        $this->assertSame(ColumnFilter::TYPE_COLLECTION, $filter->type);
        $this->assertSame('Tags', $filter->label);
        $this->assertSame('LIKE', $filter->operator);
        $this->assertSame(['name', 'display'], $filter->searchFields);
        $this->assertTrue($filter->excludeFromGlobalSearch);
        $this->assertSame(15, $filter->priority);
    }

    public function testCollectionFactoryDefaults(): void
    {
        $filter = FilterMetadata::collection(name: 'items', searchFields: ['name']);

        $this->assertSame('Items', $filter->label);
        $this->assertTrue($filter->excludeFromGlobalSearch);
        $this->assertSame(999, $filter->priority);
    }

    public function testCollectionFactoryWithGlobalSearchEnabled(): void
    {
        $filter = FilterMetadata::collection(
            name: 'attributes',
            searchFields: ['name'],
            excludeFromGlobalSearch: false
        );

        $this->assertFalse($filter->excludeFromGlobalSearch);
    }

    public function testExcludeFromGlobalSearchDefaultsFalse(): void
    {
        $filter = new FilterMetadata(name: 'test');

        $this->assertFalse($filter->excludeFromGlobalSearch);
    }

    public function testExcludeFromGlobalSearchCanBeSet(): void
    {
        $filter = new FilterMetadata(name: 'test', excludeFromGlobalSearch: true);

        $this->assertTrue($filter->excludeFromGlobalSearch);
    }

    #[PHPUnit\DataProvider('excludeFromGlobalSearchFlagProvider')]
    public function testToArrayIncludesExcludeFromGlobalSearchOnlyWhenTrue(bool $exclude, bool $expectedPresent): void
    {
        $array = FilterMetadata::collection(
            name: 'tags',
            searchFields: ['name'],
            excludeFromGlobalSearch: $exclude
        )->toArray();

        $this->assertSame($expectedPresent, array_key_exists('excludeFromGlobalSearch', $array));
        if ($expectedPresent) {
            $this->assertTrue($array['excludeFromGlobalSearch']);
        }
    }

    /** @return \Iterator<string, array{bool, bool}> */
    public static function excludeFromGlobalSearchFlagProvider(): \Iterator
    {
        yield 'true is included' => [true, true];
        yield 'false is omitted' => [false, false];
    }
}
