<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\Common\Collections\ArrayCollection;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use PHPUnit\Framework\Attributes as PHPUnit;
use Twig\Environment;

/**
 * Rendering of column values on the data source show page.
 */
#[PHPUnit\Group('functional')]
#[PHPUnit\Group('data-source')]
#[PHPUnit\Group('datasource-show')]
final class DataSourceShowPageTest extends ComponentTestCase
{
    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function valueProvider(): iterable
    {
        $mutable   = new \DateTime('2025-03-04 10:20:30');
        $immutable = new \DateTimeImmutable('2025-03-04 10:20:30');

        yield 'date' => ['date', $mutable, '2025-03-04'];
        yield 'date, immutable value' => ['date', $immutable, '2025-03-04'];
        yield 'date_immutable' => ['date_immutable', $immutable, '2025-03-04'];
        yield 'time' => ['time', $mutable, '10:20:30'];
        yield 'time_immutable' => ['time_immutable', $immutable, '10:20:30'];
        yield 'datetime' => ['datetime', $mutable, '2025-03-04 10:20:30'];
        yield 'datetime_immutable' => ['datetime_immutable', $immutable, '2025-03-04 10:20:30'];

        foreach (['date', 'time', 'datetime', 'datetimetz', 'dateinterval', 'json', 'collection', 'array', 'string'] as $type) {
            yield $type . ', null' => [$type, null, '-'];
        }

        yield 'array' => ['array', ['a', 'b'], '2 related items'];
        yield 'empty array' => ['array', [], '-'];
        yield 'collection' => ['collection', new ArrayCollection([new \stdClass(), new \stdClass()]), '2 items'];
        yield 'empty collection' => ['collection', new ArrayCollection(), '-'];
        // The test kernel overrides the boolean preview
        yield 'boolean' => ['boolean', false, '✗ False'];
        yield 'integer zero' => ['integer', 0, '0'];
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('valueProvider')]
    public function rendersValue(string $type, mixed $value, string $expected): void
    {
        $html = $this->renderCell(ColumnMetadata::create('field', 'Field', $type), $value);

        $this->assertSame($expected, trim(strip_tags($html)));
    }

    #[PHPUnit\Test]
    public function rendersDateTimeWithTimezone(): void
    {
        $value = new \DateTimeImmutable('2025-03-04 10:20:30');

        foreach (['datetimetz', 'datetimetz_immutable'] as $type) {
            $html = $this->renderCell(ColumnMetadata::create('field', 'Field', $type), $value);

            $this->assertStringContainsString('2025-03-04 10:20:30 ' . $value->format('T'), $html);
        }
    }

    #[PHPUnit\Test]
    public function rendersDateInterval(): void
    {
        $html = $this->renderCell(ColumnMetadata::create('field', 'Field', 'dateinterval'), new \DateInterval('PT2H30M'));

        $this->assertStringContainsString('2h 30m', $html);
    }

    #[PHPUnit\Test]
    public function integerPreviewDoesNotLinkIdWhenLinkingDisabled(): void
    {
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        // "@!" skips the test kernel's override of this template
        $html = $twig->render('@!KachnitelAdmin/types/integer/_preview.html.twig', [
            'entity'   => new \stdClass(),
            'value'    => 7,
            'property' => 'id',
            'linkId'   => false,
        ]);

        $this->assertSame('7', trim($html));
    }

    #[PHPUnit\Test]
    public function rendersColumnTemplateWithRowContext(): void
    {
        $column = new ColumnMetadata(name: 'field', label: 'Field', type: 'string', template: 'test/column_context.html.twig');

        $this->assertSame('field=abc entity=item cell=no', trim($this->renderCell($column, 'abc')));
    }

    #[PHPUnit\Test]
    public function columnTemplateReceivesNull(): void
    {
        $column = new ColumnMetadata(name: 'field', label: 'Field', type: 'string', template: 'test/column_status.html.twig');

        $this->assertStringContainsString('status-unknown', $this->renderCell($column, null));
    }

    #[PHPUnit\Test]
    public function usesPerSourceOverride(): void
    {
        $column = ColumnMetadata::create('overridden', 'Overridden', 'boolean');

        $this->assertSame('source-override:yes', trim($this->renderCell($column, true)));
        $this->assertSame('source-override:null', trim($this->renderCell($column, null)));
    }

    #[PHPUnit\Test]
    public function prettyPrintsJsonWithoutOverride(): void
    {
        $html = $this->renderCell(ColumnMetadata::create('field', 'Field', 'json'), ['a' => 1]);

        $this->assertStringContainsString('<pre', $html);
        $this->assertStringContainsString("{\n    &quot;a&quot;: 1\n}", $html);
    }

    private function renderCell(ColumnMetadata $column, mixed $value): string
    {
        $dataSource = $this->createStub(DataSourceInterface::class);
        $dataSource->method('getIdentifier')->willReturn('show-test');
        $dataSource->method('getColumns')->willReturn([$column->name => $column]);
        $dataSource->method('getItemValue')->willReturn($value);

        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        $html = $twig->load('@KachnitelAdmin/admin/datasource_show.html.twig')->renderBlock('content', [
            'dataSource'   => $dataSource,
            'dataSourceId' => 'show-test',
            'item'         => new \stdClass(),
        ]);

        $this->assertSame(1, preg_match('#<td>(.*)</td>#s', $html, $matches));

        return $matches[1] ?? '';
    }
}
