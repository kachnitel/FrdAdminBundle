<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\AdminBundle\DataSource\DoctrineColumnAttributeProvider;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(DoctrineColumnAttributeProvider::class)]
#[PHPUnit\Group('global-search')]
final class DoctrineColumnAttributeProviderSearchLabelsTest extends TestCase
{
    /**
     * @param list<string>          $searchableFields
     * @param array<string, string> $sortFields
     * @param list<string>          $expected
     */
    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('searchCases')]
    public function labelsTheColumnsThatSearchCovers(array $searchableFields, array $sortFields, array $expected): void
    {
        $columns = [];
        foreach (['name', 'product', 'customer'] as $name) {
            $columns[$name] = ColumnMetadata::create(name: $name);
        }

        $labels = (new DoctrineColumnAttributeProvider())->searchColumnLabels($searchableFields, $columns, $sortFields);

        $this->assertSame($expected, $labels);
    }

    /**
     * @return iterable<string, array{list<string>, array<string, string>, list<string>}>
     */
    public static function searchCases(): iterable
    {
        yield 'direct field' => [['name'], [], ['Name']];
        yield 'sort field' => [['item.name'], ['product' => 'item.name'], ['Product']];
        yield 'relation prefix, listed once' => [['customer.name', 'customer.email'], [], ['Customer']];
        yield 'unlisted field' => [['internalCode'], [], []];
    }
}
