<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\DataSourceContracts\ColumnMetadata;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

final class ColumnMetadataTest extends TestCase
{
    public function testConstructorSetsAllProperties(): void
    {
        $column = new ColumnMetadata(
            name: 'testColumn',
            label: 'Test Column',
            type: 'datetime',
            sortable: false,
            template: '@App/custom.html.twig'
        );

        $this->assertSame('testColumn', $column->name);
        $this->assertSame('Test Column', $column->label);
        $this->assertSame('datetime', $column->type);
        $this->assertFalse($column->sortable);
        $this->assertSame('@App/custom.html.twig', $column->template);
    }

    public function testConstructorDefaults(): void
    {
        $column = new ColumnMetadata(
            name: 'testColumn',
            label: 'Test Column'
        );

        $this->assertSame('string', $column->type);
        $this->assertTrue($column->sortable);
        $this->assertNull($column->template);
    }

    public function testCreateWithAllParameters(): void
    {
        $column = ColumnMetadata::create(
            name: 'createdAt',
            label: 'Created At',
            type: 'datetime',
            sortable: true,
            template: '@App/datetime.html.twig'
        );

        $this->assertSame('createdAt', $column->name);
        $this->assertSame('Created At', $column->label);
        $this->assertSame('datetime', $column->type);
        $this->assertTrue($column->sortable);
        $this->assertSame('@App/datetime.html.twig', $column->template);
    }

    #[PHPUnit\DataProvider('labelFromNameProvider')]
    public function testCreateGeneratesLabelFromName(string $name, string $expectedLabel): void
    {
        $column = ColumnMetadata::create(name: $name);

        $this->assertSame($expectedLabel, $column->label);
    }

    /** @return \Iterator<string, array{string, string}> */
    public static function labelFromNameProvider(): \Iterator
    {
        yield 'camelCase' => ['createdAt', 'Created at'];
        yield 'multi-word camelCase' => ['updatedByUser', 'Updated by user'];
        yield 'simple name' => ['name', 'Name'];
    }

    public function testCreateWithDefaults(): void
    {
        $column = ColumnMetadata::create(name: 'status');

        $this->assertSame('status', $column->name);
        $this->assertSame('Status', $column->label);
        $this->assertSame('string', $column->type);
        $this->assertTrue($column->sortable);
        $this->assertNull($column->template);
    }

    public function testCreateNonSortableColumn(): void
    {
        $column = ColumnMetadata::create(
            name: 'actions',
            sortable: false
        );

        $this->assertFalse($column->sortable);
    }

    #[PHPUnit\DataProvider('columnTypeProvider')]
    public function testDifferentTypes(string $type): void
    {
        $column = ColumnMetadata::create(name: 'field', type: $type);

        $this->assertSame($type, $column->type);
    }

    /** @return \Iterator<string, array{string}> */
    public static function columnTypeProvider(): \Iterator
    {
        foreach (['string', 'integer', 'boolean', 'datetime', 'date', 'json', 'text', 'collection', 'relation'] as $type) {
            yield $type => [$type];
        }
    }

    public function testReadonlyClass(): void
    {
        $column = new ColumnMetadata(name: 'test', label: 'Test');

        // Verify it's a readonly class by checking the reflection
        $reflection = new \ReflectionClass($column);
        $this->assertTrue($reflection->isReadOnly());
    }
}
