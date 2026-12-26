<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\PathInvoice;
use Kachnitel\AdminBundle\Tests\Fixtures\PathLineItem;
use Kachnitel\AdminBundle\Tests\Fixtures\PathOrder;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/**
 * Permissions, template priority, URL state and query count of related columns.
 * No user is authenticated, so PathOrder::$internalNote (ROLE_MANAGER) is denied.
 */
#[PHPUnit\Group('related-columns')]
final class RelatedColumnAccessTest extends ComponentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->pushRequest([]);

        foreach (['shipped' => 'note-zulu', 'draft' => 'note-alpha', 'paid' => 'note-mike', 'new' => 'note-bravo'] as $status => $note) {
            $order = new PathOrder();
            $order->setStatus($status);
            $order->setInternalNote($note);
            $this->em->persist($order);

            $item = new PathLineItem();
            $item->setOrder($order);
            $this->em->persist($item);

            $invoice = new PathInvoice();
            $invoice->setOrder($order);
            $this->em->persist($invoice);
        }

        $this->em->flush();
    }

    #[PHPUnit\Test]
    public function hiddenRelatedFieldIsNotShown(): void
    {
        $component = $this->list(PathInvoice::class);
        $list = $this->getEntityList($component);

        self::assertNotContains('order.internalNote', $list->getColumns());
        self::assertArrayNotHasKey('order.internalNote', $list->getFilterMetadata());
        self::assertStringNotContainsString('note-zulu', $component->render()->toString());
    }

    #[PHPUnit\Test]
    public function hiddenRelatedFieldCannotBeFilteredSearchedOrSortedBy(): void
    {
        $filtered = $this->list(PathInvoice::class, ['columnFilters' => ['order.internalNote' => 'zulu']]);
        self::assertCount(4, $this->getEntityList($filtered)->getEntities());

        $searched = $this->list(PathInvoice::class, ['search' => 'note-zulu']);
        self::assertCount(0, $this->getEntityList($searched)->getEntities());

        $sorted = $this->list(PathInvoice::class, ['sortBy' => 'order.internalNote', 'sortDirection' => 'ASC']);
        self::assertSame(['shipped', 'draft', 'paid', 'new'], $this->statuses($sorted));
    }

    #[PHPUnit\Test]
    public function rootPathTemplateWinsOverRelatedEntityTemplate(): void
    {
        $html = $this->list(PathLineItem::class)->render()->toString();

        self::assertStringContainsString('root-override:shipped', $html);
        self::assertStringNotContainsString('order-status-override', $html);
    }

    #[PHPUnit\Test]
    public function customColumnAndRelatedEntityTemplatesApply(): void
    {
        $html = $this->list(PathInvoice::class)->render()->toString();

        self::assertStringContainsString('invoice-custom:shipped', $html);
        self::assertStringContainsString('order-custom-reference:REF', $html);
        self::assertStringContainsString('order-number-override:7', $html);
    }

    #[PHPUnit\Test]
    public function filterIsReadFromUrl(): void
    {
        $this->pushRequest(['columnFilters' => ['order.status' => 'ship']]);

        $component = $this->list(PathLineItem::class);

        self::assertSame(['order.status' => 'ship'], $this->getEntityList($component)->columnFilters);
        self::assertSame(['shipped'], $this->statuses($component));
    }

    #[PHPUnit\Test]
    public function filterSurvivesLiveRoundTrips(): void
    {
        $component = $this->list(PathLineItem::class);

        $component->emit('filter:updated', ['column' => 'order.status', 'value' => 'draf']);
        $component->set('sortDirection', 'ASC');

        self::assertSame(['order.status' => 'draf'], $this->getEntityList($component)->columnFilters);
        self::assertSame(['draft'], $this->statuses($component));
    }

    #[PHPUnit\Test]
    public function relatedRowsAreLoadedWithAConstantNumberOfQueries(): void
    {
        self::assertSame($this->queriesForPageOf(2), $this->queriesForPageOf(4));
    }

    private function queriesForPageOf(int $size): int
    {
        $this->em->clear();
        $component = $this->list(PathLineItem::class, ['itemsPerPage' => $size]);
        $list = $this->getEntityList($component);
        $this->em->clear();

        $queries = self::getContainer()->get('doctrine.debug_data_holder');
        self::assertInstanceOf(\Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder::class, $queries);
        $queries->reset();

        $entities = $list->getEntities();
        self::assertCount($size, $entities);
        foreach ($entities as $entity) {
            self::assertNotNull($list->getEntityValue($entity, 'order.status'));
        }

        $executed = $queries->getData()['default'] ?? null;
        self::assertIsArray($executed);

        return count($executed);
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $props
     */
    private function list(string $class, array $props = []): TestLiveComponent
    {
        return $this->createLiveComponent(
            name: EntityList::class,
            data: [
                'entityClass' => $class,
                'entityShortClass' => (new \ReflectionClass($class))->getShortName(),
            ] + $props,
        );
    }

    /**
     * @return list<string>
     */
    private function statuses(TestLiveComponent $component): array
    {
        $statuses = [];
        foreach ($this->getEntityList($component)->getEntities() as $item) {
            self::assertTrue($item instanceof PathLineItem || $item instanceof PathInvoice);
            $statuses[] = $item->getOrder()?->getStatus() ?? '';
        }

        return $statuses;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function pushRequest(array $query): void
    {
        $session = new Session(new MockArraySessionStorage());
        $request = new Request($query);
        $request->setSession($session);
        $stack = self::getContainer()->get('request_stack');
        self::assertInstanceOf(\Symfony\Component\HttpFoundation\RequestStack::class, $stack);
        // URL state is read from the main request, so this one must be the only one
        while ($stack->pop() !== null) {
        }
        $stack->push($request);
    }
}
