<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\RelatedEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use Kachnitel\EntityComponentsBundle\Components\Field\RelationshipField;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/**
 * Regression tests: inline-editing a ManyToOne relationship must start from the
 * currently stored value, and saving without changing it must not clear it.
 *
 * Reported symptom: toggling edit on a relationship cell showed "None selected"
 * instead of the current value, and pressing Save then set the relation to null.
 *
 * ## Why the entity manager is cleared between mount and action
 *
 * In the browser the field is mounted during one request (the list render) and
 * activateEditing / save run in a *later* request with a fresh EntityManager.
 * Clearing the manager reproduces that: the component is rehydrated from its
 * dehydrated LiveProps only, and the relation has to be re-resolved from the DB.
 * The owner is reloaded after clear() so its relation is an uninitialised proxy,
 * as it is when rows come from the list query.
 *
 * Fixture: TestEntity::$relatedEntity (ManyToOne → RelatedEntity). The test
 * kernel's voter grants everything, so canEdit() passes.
 */
#[PHPUnit\Group('inline-edit')]
#[PHPUnit\Group('inline-edit-relationship')]
final class InlineEditRelationshipFieldTest extends ComponentTestCase
{
    private const FIELD_COMPONENT = 'K:Entity:Field:Relationship';
    private const PROPERTY        = 'relatedEntity';

    /**
     * Persists an owner pointing at a related entity, then returns a freshly
     * loaded owner (relation uninitialised) plus the related entity's id.
     *
     * @return array{owner: TestEntity, ownerId: int, relatedId: int}
     */
    private function createOwnerWithRelation(string $relatedName = 'Acme'): array
    {
        $related = (new RelatedEntity())->setName($relatedName)->setEmail('acme@example.test');
        $this->em->persist($related);

        $owner = (new TestEntity())->setName('Owner')->setRelatedEntity($related);
        $this->em->persist($owner);
        $this->em->flush();

        $ownerId   = $owner->getId();
        $relatedId = $related->getId();
        self::assertNotNull($ownerId);
        self::assertNotNull($relatedId);

        $this->em->clear();

        $reloaded = $this->em->find(TestEntity::class, $ownerId);
        self::assertInstanceOf(TestEntity::class, $reloaded);

        return ['owner' => $reloaded, 'ownerId' => $ownerId, 'relatedId' => $relatedId];
    }

    private function mountField(TestEntity $owner): TestLiveComponent
    {
        return $this->createLiveComponent(
            name: self::FIELD_COMPONENT,
            data: ['entity' => $owner, 'property' => self::PROPERTY],
        );
    }

    private function fieldComponent(TestLiveComponent $field): RelationshipField
    {
        $component = $field->component();
        self::assertInstanceOf(RelationshipField::class, $component);

        return $component;
    }

    #[PHPUnit\Group('inline-edit-relationship-state')]
    public function testSelectedIdIsInitialisedFromCurrentRelationOnMount(): void
    {
        $fixture = $this->createOwnerWithRelation();

        $field = $this->mountField($fixture['owner']);

        $this->assertSame($fixture['relatedId'], $this->fieldComponent($field)->selectedId);
    }

    #[PHPUnit\Group('inline-edit-relationship-state')]
    public function testSelectedIdSurvivesHydrationWhenEditIsActivated(): void
    {
        $fixture = $this->createOwnerWithRelation();
        $field   = $this->mountField($fixture['owner']);

        // Next request: fresh EntityManager, component rebuilt from LiveProps only.
        $this->em->clear();
        $field->call('activateEditing');

        $component = $this->fieldComponent($field);
        $this->assertTrue($component->editMode);
        $this->assertSame(
            $fixture['relatedId'],
            $component->selectedId,
            'Activating edit must keep the currently stored relation selected.',
        );
    }

    #[PHPUnit\Group('inline-edit-relationship-template')]
    public function testEditModeShowsCurrentValueInsteadOfNoneSelected(): void
    {
        $fixture = $this->createOwnerWithRelation('Acme');
        $field   = $this->mountField($fixture['owner']);

        $this->em->clear();
        $field->call('activateEditing');
        $html = (string) $field->render();

        $this->assertStringContainsString('Acme', $html);
        $this->assertStringNotContainsString('None selected', $html);
    }

    #[PHPUnit\Group('inline-edit-relationship-state')]
    public function testSaveWithoutChangingSelectionKeepsRelation(): void
    {
        $fixture = $this->createOwnerWithRelation();
        $field   = $this->mountField($fixture['owner']);

        $this->em->clear();
        $field->call('activateEditing');
        $this->em->clear();
        $field->call('save');

        $this->em->clear();
        $reloaded = $this->em->find(TestEntity::class, $fixture['ownerId']);
        self::assertInstanceOf(TestEntity::class, $reloaded);

        $this->assertSame(
            $fixture['relatedId'],
            $reloaded->getRelatedEntity()?->getId(),
            'Saving an untouched relationship must not set it to null.',
        );
    }

    /**
     * Diagnostic: the browser rehydrates from the data-live-props-value attribute
     * of the *display-mode* render. If selectedId is missing or null there, the
     * value is lost before any action runs (serialization side). If it is present
     * but testSelectedIdSurvivesHydrationWhenEditIsActivated fails, the value is
     * lost during hydration (server side).
     */
    #[PHPUnit\Group('inline-edit-relationship-state')]
    public function testDisplayRenderDehydratesSelectedIdIntoLiveProps(): void
    {
        $fixture = $this->createOwnerWithRelation();
        $field   = $this->mountField($fixture['owner']);

        $html = (string) $field->render();

        self::assertSame(
            1,
            preg_match('/data-live-props-value="([^"]*)"/', $html, $matches),
            'Rendered field must carry data-live-props-value.',
        );

        /** @var array<string, mixed>|null $props */
        $props = json_decode(html_entity_decode($matches[1]), true);
        self::assertIsArray($props);
        $this->assertArrayHasKey('selectedId', $props);
        $this->assertSame($fixture['relatedId'], $props['selectedId']);
    }
}
