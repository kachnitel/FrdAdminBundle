<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnTypeMapper;
use Kachnitel\AdminBundle\DataSource\DoctrineCustomColumnProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineFilterConverter;
use Kachnitel\AdminBundle\DataSource\DoctrineItemValueResolver;
use Kachnitel\AdminBundle\DataSource\DoctrineRelatedColumnProvider;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('related-columns')]
final class DoctrineRelatedColumnProviderTest extends TestCase
{
    // ── Columns and sortField ──────────────────────────────────────────────────

    #[PHPUnit\Test]
    #[PHPUnit\TestWith([false, true])]
    #[PHPUnit\TestWith([true, false])]
    public function relatedColumnIsSortableUnlessItEndsInARelation(bool $leafIsAssociation, bool $sortable): void
    {
        $column = $this->provider(['order.customer' => $this->path('order.customer', $leafIsAssociation)])
            ->getColumn(RelatedRoot::class, 'order.customer');

        self::assertSame('order.customer', $column->name);
        self::assertSame('Order customer', $column->label);
        self::assertSame('string', $column->type);
        self::assertSame($sortable, $column->sortable);
    }

    #[PHPUnit\Test]
    public function sortFieldOnAPlainFieldLeavesTheColumnUntouched(): void
    {
        $column = ColumnMetadata::create(name: 'summary', sortable: true);
        $provider = $this->provider(['order.status' => $this->path('order.status')]);

        self::assertSame($column, $provider->checkSortField(RelatedRoot::class, $column, 'order.status'));
    }

    #[PHPUnit\Test]
    public function sortFieldEndingInARelationDisablesSortingOnly(): void
    {
        $column = new ColumnMetadata(
            name: 'summary',
            label: 'Summary',
            type: 'custom',
            sortable: true,
            template: 'summary.html.twig',
        );
        $provider = $this->provider(['order.customer' => $this->path('order.customer', true)]);

        $checked = $provider->checkSortField(RelatedRoot::class, $column, 'order.customer');

        self::assertFalse($checked->sortable);
        self::assertSame('summary', $checked->name);
        self::assertSame('Summary', $checked->label);
        self::assertSame('custom', $checked->type);
        self::assertSame('summary.html.twig', $checked->template);
    }

    // ── Filters ────────────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function customColumnIsFilteredThroughItsSortFieldUnderItsOwnNameAndLabel(): void
    {
        $filters = $this->provider(['order.status' => $this->path('order.status')])
            ->getFilters(RelatedRoot::class, null, null);

        // "plain" has no sortField, so there is nothing to filter it by
        self::assertSame(['summary'], array_keys($filters));
        self::assertSame('summary', $filters['summary']->name);
        self::assertSame('Order summary', $filters['summary']->label);
    }

    #[PHPUnit\Test]
    public function configuredColumnsLimitFiltersToPathsAndCustomColumns(): void
    {
        $filters = $this->provider(['order.status' => $this->path('order.status')])
            ->getFilters(RelatedRoot::class, ['id', 'order.status'], null);

        self::assertSame(['order.status'], array_keys($filters));
        self::assertSame('Order status', $filters['order.status']->label);
    }

    #[PHPUnit\Test]
    public function filterableColumnsRestrictsRelatedAndCustomFilters(): void
    {
        $filters = $this->provider(['order.status' => $this->path('order.status')])
            ->getFilters(RelatedRoot::class, ['order.status', 'summary'], ['summary']);

        self::assertSame(['summary'], array_keys($filters));
    }

    #[PHPUnit\Test]
    public function toManyLeafGetsNoFilter(): void
    {
        $provider = $this->provider(['order.lines' => $this->path('order.lines', true)], collectionLeaf: true);

        self::assertSame([], $provider->getFilters(RelatedRoot::class, ['order.lines'], null));
    }

    /**
     * @param array{type: string, enabled?: bool}|null $config
     */
    #[PHPUnit\Test]
    #[PHPUnit\TestWith([null], 'target is not filterable')]
    #[PHPUnit\TestWith([['type' => 'text', 'enabled' => false]], 'target filter disabled')]
    public function filterFollowsTheTargetPropertyConfiguration(?array $config): void
    {
        $provider = $this->provider(['order.status' => $this->path('order.status')], config: $config);

        self::assertSame([], $provider->getFilters(RelatedRoot::class, ['order.status'], null));
    }

    // ── Value traversal ────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function initializesEachRelatedObjectBeforeReadingFromIt(): void
    {
        $root = new \stdClass();
        $order = new \stdClass();
        $customer = new \stdClass();
        $log = [];

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($this->createStub(ClassMetadata::class));
        $em->method('initializeObject')->willReturnCallback(
            static function (object $object) use (&$log, $order): void {
                $log[] = $object === $order ? 'init order' : 'init customer';
            },
        );

        $values = $this->createStub(DoctrineItemValueResolver::class);
        $values->method('resolve')->willReturnCallback(
            static function (object $item, string $field) use (&$log, $order, $customer): mixed {
                $log[] = 'read ' . $field;

                return match ($field) {
                    'order' => $order,
                    'customer' => $customer,
                    'name' => 'Ada',
                };
            },
        );

        $provider = $this->provider(['order.customer.name' => $this->twoHopPath()], em: $em, values: $values);

        self::assertSame('Ada', $provider->getValue($root, RelatedRoot::class, 'order.customer.name'));
        self::assertSame(['read order', 'init order', 'read customer', 'init customer', 'read name'], $log);
    }

    #[PHPUnit\Test]
    #[PHPUnit\TestWith([null], 'null relation')]
    #[PHPUnit\TestWith(['not an object'], 'unreadable relation')]
    public function returnsNullAndStopsAtAMissingRelation(?string $relation): void
    {
        $values = $this->createMock(DoctrineItemValueResolver::class);
        $values->expects($this->once())->method('resolve')->willReturn($relation);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($this->createStub(ClassMetadata::class));
        $em->expects($this->never())->method('initializeObject');

        $provider = $this->provider(['order.customer.name' => $this->twoHopPath()], em: $em, values: $values);

        self::assertNull($provider->getValue(new \stdClass(), RelatedRoot::class, 'order.customer.name'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function path(string $path, bool $leafIsAssociation = false): ColumnPath
    {
        [, $leaf] = explode('.', $path);

        return new ColumnPath(
            $path,
            [['class' => RelatedRoot::class, 'property' => 'order']],
            RelatedLeaf::class,
            $leaf,
            $leafIsAssociation,
        );
    }

    private function twoHopPath(): ColumnPath
    {
        return new ColumnPath(
            'order.customer.name',
            [
                ['class' => RelatedRoot::class, 'property' => 'order'],
                ['class' => RelatedLeaf::class, 'property' => 'customer'],
            ],
            RelatedLeaf::class,
            'name',
            false,
        );
    }

    /**
     * @param array<string, ColumnPath>                $paths  Paths the resolver knows about
     * @param array{type: string, enabled?: bool}|null $config Filter config of every leaf property
     */
    private function provider(
        array $paths,
        ?array $config = ['type' => 'text'],
        bool $collectionLeaf = false,
        ?EntityManagerInterface $em = null,
        ?DoctrineItemValueResolver $values = null,
    ): DoctrineRelatedColumnProvider {
        if ($em === null) {
            $metadata = $this->createStub(ClassMetadata::class);
            $metadata->method('isCollectionValuedAssociation')->willReturn($collectionLeaf);
            $em = $this->createStub(EntityManagerInterface::class);
            $em->method('getClassMetadata')->willReturn($metadata);
        }

        $resolver = $this->createStub(ColumnPathResolver::class);
        $resolver->method('isPath')->willReturnCallback(
            static fn (string $class, string $name): bool => isset($paths[$name]),
        );
        $resolver->method('resolve')->willReturnCallback(
            static fn (string $class, string $path): ColumnPath => $paths[$path],
        );

        $typeMapper = $this->createStub(DoctrineColumnTypeMapper::class);
        $typeMapper->method('getColumnType')->willReturn('string');

        $filterMetadata = $this->createStub(FilterMetadataProvider::class);
        $filterMetadata->method('getFilterForProperty')->willReturn($config);

        return new DoctrineRelatedColumnProvider(
            $em,
            $resolver,
            new DoctrineCustomColumnProvider(),
            $typeMapper,
            $filterMetadata,
            new DoctrineFilterConverter(),
            $values ?? new DoctrineItemValueResolver(),
        );
    }
}

#[AdminCustomColumn(name: 'summary', template: 'summary.html.twig', label: 'Order summary', sortField: 'order.status')]
#[AdminCustomColumn(name: 'plain', template: 'plain.html.twig')]
final class RelatedRoot {}

final class RelatedLeaf {}
