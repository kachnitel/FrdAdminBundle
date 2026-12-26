<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSourceFactory;
use Kachnitel\AdminBundle\Tests\Fixtures\PathLineItem;
use Kachnitel\AdminBundle\Tests\Fixtures\PathOrder;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use PHPUnit\Framework\Attributes as PHPUnit;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Twig\Runtime\AdminColumnPathRuntime;
use Kachnitel\AdminBundle\Twig\Runtime\AdminEntityInfoRuntime;
use Kachnitel\AdminBundle\Tests\Fixtures\DeepEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\MiddleEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\EntityWithNestedFilter;

/**
 * A plain `order.status` column, with no AdminCustomColumn.
 */
#[PHPUnit\Group('related-columns')]
final class RelatedColumnTest extends ComponentTestCase
{
    private PathLineItem $shipped;

    private PathLineItem $draft;

    private PathLineItem $orphan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shipped = $this->lineItem('shipped');
        $this->draft = $this->lineItem('draft');
        $this->orphan = $this->lineItem(null);
        $this->em->flush();
    }

    #[PHPUnit\Test]
    public function exposesColumnAndValue(): void
    {
        $column = $this->dataSource()->getColumns()['order.status'];

        self::assertSame('Order status', $column->label);
        self::assertSame('string', $column->type);
        self::assertTrue($column->sortable);
        self::assertSame('shipped', $this->dataSource()->getItemValue($this->shipped, 'order.status'));
        self::assertNull($this->dataSource()->getItemValue($this->orphan, 'order.status'));
    }

    #[PHPUnit\Test]
    public function readsValueThroughAnUnloadedRelation(): void
    {
        $id = $this->shipped->getId();
        $this->em->clear();
        $item = $this->em->find(PathLineItem::class, $id);
        self::assertInstanceOf(PathLineItem::class, $item);

        self::assertSame('shipped', $this->dataSource()->getItemValue($item, 'order.status'));
    }

    #[PHPUnit\Test]
    public function sortsByRelatedFieldAndKeepsRowsWithoutRelation(): void
    {
        $ids = $this->ids('', [], 'order.status');

        self::assertCount(3, $ids);
        self::assertLessThan(
            array_search($this->shipped->getId(), $ids, true),
            array_search($this->draft->getId(), $ids, true),
        );
    }

    #[PHPUnit\Test]
    public function filtersByRelatedField(): void
    {
        self::assertArrayHasKey('order.status', $this->dataSource()->getFilters());
        self::assertSame([$this->shipped->getId()], $this->ids('', ['order.status' => 'ship'], 'id'));
    }

    #[PHPUnit\Test]
    public function combinesSearchFilterRelationFilterAndSortOnOneJoin(): void
    {
        $filters = ['order.status' => 'ship', 'order' => (string) $this->shipped->getOrder()?->getId()];

        self::assertSame([$this->shipped->getId()], $this->ids('shipped', $filters, 'order.status'));
    }

    #[PHPUnit\Test]
    public function globalSearchCoversRelatedColumn(): void
    {
        self::assertSame([$this->draft->getId()], $this->ids('draf', [], 'id'));
    }

    #[PHPUnit\Test]
    public function rendersRelatedValue(): void
    {
        $html = $this->createLiveComponent(
            name: EntityList::class,
            data: ['entityClass' => PathLineItem::class, 'entityShortClass' => 'PathLineItem'],
        )->render()->toString();

        self::assertStringContainsString('shipped', $html);
        self::assertStringContainsString('draft', $html);
    }

    private function lineItem(?string $status): PathLineItem
    {
        $item = new PathLineItem();

        if ($status !== null) {
            $order = new PathOrder();
            $order->setStatus($status);
            $this->em->persist($order);
            $item->setOrder($order);
        }

        $this->em->persist($item);

        return $item;
    }

    private function dataSource(): DoctrineDataSource
    {
        $factory = static::getContainer()->get(DoctrineDataSourceFactory::class);
        self::assertInstanceOf(DoctrineDataSourceFactory::class, $factory);

        return $factory->createForClass(PathLineItem::class);
    }

    /**
     * @param array<string, string> $filters
     * @return list<int|null>
     */
    private function ids(string $search, array $filters, string $sortBy): array
    {
        $result = $this->dataSource()->query($search, $filters, $sortBy, 'ASC', 1, 20);
        $ids = [];

        foreach ($result->items as $item) {
            self::assertInstanceOf(PathLineItem::class, $item);
            $ids[] = $item->getId();
        }

        return $ids;
    }

    #[PHPUnit\Test]
    public function preloadsARelationThatEndsAColumnPath(): void
    {
        $id = $this->nestedItem();
        $item = $this->em->find(EntityWithNestedFilter::class, $id);
        self::assertNotNull($item);

        $this->pathQuery()->preload(EntityWithNestedFilter::class, [$item]);

        $deep = $item->getMiddle()?->getDeep();
        self::assertNotNull($deep);
        self::assertFalse($this->em->isUninitializedObject($deep));
    }

    #[PHPUnit\Test]
    public function rendersACellForAPathThatEndsInARelation(): void
    {
        $item = $this->em->find(EntityWithNestedFilter::class, $this->nestedItem());
        self::assertNotNull($item);
        $runtime = new AdminColumnPathRuntime(
            $this->em,
            $this->nestedResolver(),
            new AdminEntityInfoRuntime(new AttributeHelper(), $this->em),
        );

        $cell = $runtime->getPathCell($item, EntityWithNestedFilter::class, 'middle.deep');

        self::assertNotNull($cell);
        self::assertSame($item->getMiddle(), $cell['entity']);
        self::assertSame('deep', $cell['property']);
    }

    private function nestedItem(): int
    {
        $deep = new DeepEntity();
        $deep->setLabel('bottom');
        $middle = new MiddleEntity();
        $middle->setTitle('centre');
        $middle->setDeep($deep);
        $item = new EntityWithNestedFilter();
        $item->setMiddle($middle);
        foreach ([$deep, $middle, $item] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $id = (int) $item->getId();
        $this->em->clear();

        return $id;
    }

    private function nestedResolver(): ColumnPathResolver
    {
        return new ColumnPathResolver($this->em);
    }

    private function pathQuery(): ColumnPathQuery
    {
        $path = $this->nestedResolver()->resolve(EntityWithNestedFilter::class, 'middle.deep');
        $resolver = $this->createStub(ColumnPathResolver::class);
        $resolver->method('configuredPaths')->willReturn(['middle.deep' => 'middle.deep']);
        $resolver->method('resolve')->willReturn($path);

        return new ColumnPathQuery(
            $this->em,
            new ListQueryColumnGuard($this->em, $this->createStub(ColumnPermissionService::class)),
            $resolver,
        );
    }
}
