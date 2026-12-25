<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\EntityWithRelationInColumns;
use Kachnitel\AdminBundle\Tests\Fixtures\RelatedEntity;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/**
 * Reproduces the inline relationship edit bug through the real nesting:
 * EntityList (live) → K:Entity:Field:Relationship (live child).
 *
 * The standalone field tests (InlineEditRelationshipFieldTest) pass, so the
 * value is lost somewhere in how the list mounts / re-renders its field
 * children. These tests follow the browser flow:
 *
 *   1. the list renders (children mounted, props dehydrated into HTML),
 *   2. the user clicks the row's pencil → `editRow` runs against a freshly
 *      hydrated list (EntityManager cleared) and the list re-renders,
 *   3. the browser reads each child's `data-live-props-value` from that HTML
 *      and later rehydrates the child from it when ✎ is clicked.
 *
 * So the assertion is on the child's dehydrated props in the *list's* HTML:
 * if `selectedId` is null/missing there, activateEditing can never recover it.
 *
 * Rows come from the list's data source, so the relation is an uninitialised
 * proxy exactly as in production.
 */
#[PHPUnit\Group('inline-edit')]
#[PHPUnit\Group('inline-edit-relationship')]
#[PHPUnit\Group('inline-edit-relationship-list')]
final class EntityListInlineEditRelationshipTest extends ComponentTestCase
{
    private const PROPERTY = 'relatedEntity';

    /** @return array{rowId: int, relatedId: int} */
    private function createRowWithRelation(string $relatedName = 'Acme'): array
    {
        $related = (new RelatedEntity())->setName($relatedName)->setEmail('acme@example.test');
        $this->em->persist($related);

        $row = (new EntityWithRelationInColumns())->setTitle('Row')->setRelatedEntity($related);
        $this->em->persist($row);
        $this->em->flush();

        $rowId     = $row->getId();
        $relatedId = $related->getId();
        self::assertNotNull($rowId);
        self::assertNotNull($relatedId);

        $this->em->clear();

        return ['rowId' => $rowId, 'relatedId' => $relatedId];
    }

    /** @param array<string, mixed> $extra */
    private function makeList(array $extra = []): TestLiveComponent
    {
        return $this->createLiveComponent(
            name: EntityList::class,
            data: array_merge(
                [
                    'entityClass'      => EntityWithRelationInColumns::class,
                    'entityShortClass' => 'EntityWithRelationInColumns',
                ],
                $extra,
            ),
        );
    }

    /**
     * Decoded data-live-props-value of the field component for $property, as
     * rendered inside the list HTML — i.e. what the browser rehydrates from.
     *
     * @return array<string, mixed>|null
     */
    private function fieldProps(string $html, string $property): ?array
    {
        preg_match_all('/data-live-props-value="([^"]*)"/', $html, $matches);

        foreach ($matches[1] as $raw) {
            $props = json_decode(html_entity_decode($raw), true);

            if (is_array($props) && ($props['property'] ?? null) === $property) {
                /** @var array<string, mixed> $props */
                return $props;
            }
        }

        return null;
    }

    #[PHPUnit\Group('inline-edit-relationship-list-render')]
    public function testEditingRowRenderCarriesSelectedIdInFieldProps(): void
    {
        $fixture = $this->createRowWithRelation();
        $list    = $this->makeList(['editingRowId' => $fixture['rowId']]);

        $props = $this->fieldProps((string) $list->render(), self::PROPERTY);

        self::assertNotNull($props, 'Editing row must render a relationship field component.');
        $this->assertArrayHasKey('selectedId', $props);
        $this->assertSame($fixture['relatedId'], $props['selectedId']);
    }

    /**
     * The browser path: list hydrated from props in a new request, then
     * `editRow` re-renders it with the children mounted during that render.
     */
    #[PHPUnit\Group('inline-edit-relationship-list-render')]
    public function testRenderAfterEditRowActionCarriesSelectedIdInFieldProps(): void
    {
        $fixture = $this->createRowWithRelation();
        $list    = $this->makeList();

        $this->em->clear();
        $list->call('editRow', ['id' => $fixture['rowId']]);

        $props = $this->fieldProps((string) $list->render(), self::PROPERTY);

        self::assertNotNull($props, 'Editing row must render a relationship field component.');
        $this->assertArrayHasKey('selectedId', $props);
        $this->assertSame(
            $fixture['relatedId'],
            $props['selectedId'],
            'selectedId must be dehydrated into the field props after the list re-renders.',
        );
    }
}
