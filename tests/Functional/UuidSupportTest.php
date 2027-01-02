<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Service\CollectionScopeResolver;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Tests\Fixtures\UlidEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\UuidEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\UuidEntityFormType;
use Kachnitel\AdminBundle\Twig\Components\AdminAction\DeleteButton;
use Kachnitel\AdminBundle\Twig\Components\AdminEntityForm;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use Kachnitel\AdminBundle\Utils\EntityHelper;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

#[PHPUnit\Group('uuid')]
final class UuidSupportTest extends ComponentTestCase
{
    private const MISSING_UUID = '01890000-0000-7000-8000-000000000000';

    protected function setUp(): void
    {
        parent::setUp();

        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        self::getContainer()->get('request_stack')->push($request);
    }

    #[PHPUnit\Test]
    public function showAndEditPagesAcceptUuidAndUlid(): void
    {
        $owner = $this->owner('Owner');
        $child = $this->child('Child', $owner);

        foreach (['/admin/uuid-entity/' . $owner->getId(), '/admin/ulid-entity/' . $child->getId()] as $url) {
            $this->assertSame(200, $this->get($url), $url);
            $this->assertSame(200, $this->get($url . '/edit'), $url . '/edit');
        }
    }

    /** @return iterable<string, array{string}> */
    public static function unknownUrls(): iterable
    {
        yield 'missing uuid' => ['/admin/uuid-entity/' . self::MISSING_UUID];
        yield 'integer for uuid entity' => ['/admin/uuid-entity/5'];
        yield 'ulid for uuid entity' => ['/admin/uuid-entity/01ARZ3NDEKTSV4RRFFQ69G5FAV'];
        yield 'uuid for ulid entity' => ['/admin/ulid-entity/' . self::MISSING_UUID];
        yield 'uuid for integer entity' => ['/admin/test-entity/' . self::MISSING_UUID];
        yield 'free-form string' => ['/admin/uuid-entity/some-slug'];
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('unknownUrls')]
    public function wrongOrUnknownIdsAreNotFound(string $url): void
    {
        $this->assertSame(404, $this->get($url));
    }

    #[PHPUnit\Test]
    public function dataRouteRedirectsToTheEntityPage(): void
    {
        $owner = $this->owner('Owner');

        $response = $this->handle('/admin/data/UuidEntity/' . $owner->getId());

        $this->assertSame('/admin/uuid-entity/' . $owner->getId(), $response->headers->get('Location'));
    }

    #[PHPUnit\Test]
    public function deleteFormOnTheShowPageRemovesTheEntity(): void
    {
        $id = (string) $this->owner('Delete me')->getId();

        $this->submitFirstForm('/admin/uuid-entity/' . $id, '/admin/uuid-entity/' . $id);

        $this->em->clear();
        $this->assertNull($this->em->find(UuidEntity::class, $id));
    }

    #[PHPUnit\Test]
    public function archiveRowActionArchivesTheEntity(): void
    {
        $id = (string) $this->owner('Archive me')->getId();

        $this->submitFirstForm('/admin/uuid-entity', '/admin/uuid-entity/' . $id . '/archive');

        $this->em->clear();
        $this->assertTrue($this->em->find(UuidEntity::class, $id)?->isArchived());
    }

    #[PHPUnit\Test]
    public function savingANewUuidEntityRedirectsToItsEditPage(): void
    {
        $component = $this->createLiveComponent('K:Admin:EntityForm', [
            'entityClass' => UuidEntity::class,
            'formTypeClass' => UuidEntityFormType::class,
        ]);
        $component->set('uuid_entity_form', ['name' => 'Fresh']);
        $component->call('save');

        $entity = $this->em->getRepository(UuidEntity::class)->findOneBy(['name' => 'Fresh']);
        $this->assertNotNull($entity);
        $this->assertSame(
            '/admin/uuid-entity/' . $entity->getId() . '/edit',
            $component->response()->headers->get('Location'),
        );
    }

    #[PHPUnit\Test]
    public function editFormMountsWithAStringIdAndSaves(): void
    {
        $owner = $this->owner('Before');

        $component = $this->createLiveComponent('K:Admin:EntityForm', [
            'entityClass' => UuidEntity::class,
            'formTypeClass' => UuidEntityFormType::class,
            'entityId' => (string) $owner->getId(),
        ]);
        $component->set('uuid_entity_form', ['name' => 'After']);
        $component->call('save');

        $form = $component->component();
        $this->assertInstanceOf(AdminEntityForm::class, $form);
        $this->assertSame((string) $owner->getId(), $form->entityId);
        $this->em->clear();
        $this->assertSame('After', $this->em->find(UuidEntity::class, $owner->getId())?->getName());
    }

    #[PHPUnit\Test]
    public function inlineRowEditingWorks(): void
    {
        $owner = $this->owner('Row');

        $component = $this->createLiveComponent('K:Admin:EntityList', [
            'entityClass' => UuidEntity::class,
            'entityShortClass' => 'UuidEntity',
        ]);
        $component->call('editRow', ['id' => (string) $owner->getId()]);

        $list = $component->component();
        $this->assertInstanceOf(EntityList::class, $list);
        $this->assertTrue($list->isRowEditing($owner));
        $this->assertSame((string) $owner->getId(), $list->getEntityId($owner));
    }

    #[PHPUnit\Test]
    public function batchDeleteRemovesSelectedAndSkipsMalformedIds(): void
    {
        $owner = $this->owner('Doomed');
        $id = (string) $owner->getId();

        $component = $this->createLiveComponent(DeleteButton::class, [
            'entityClass' => UuidEntity::class,
            'entityShortClass' => 'UuidEntity',
            'selectedIds' => [$id, 'garbage'],
        ]);
        $component->call('execute');

        $this->em->clear();
        $this->assertNull($this->em->find(UuidEntity::class, $id));
    }

    #[PHPUnit\Test]
    public function collectionScopeFindsOnlyTheOwnersItems(): void
    {
        $owner = $this->owner('Owner');
        $child = $this->child('Mine', $owner);
        $this->child('Theirs', $this->owner('Other'));

        /** @var CollectionScopeResolver $resolver */
        $resolver = self::getContainer()->get(CollectionScopeResolver::class);
        [$dql, $parameters] = $resolver->resolve([
            'ownerClass' => UuidEntity::class,
            'ownerId' => (string) $owner->getId(),
            'property' => 'children',
        ], UlidEntity::class);

        /** @var EntityListQueryService $query */
        $query = self::getContainer()->get(EntityListQueryService::class);
        $result = $query->getEntities(
            entityClass: UlidEntity::class,
            repositoryMethod: null,
            search: '',
            columnFilters: [],
            filterMetadata: [],
            sortBy: 'id',
            sortDirection: 'ASC',
            page: 1,
            itemsPerPage: 50,
            scopeDqlCondition: $dql,
            scopeParameters: $parameters,
        );

        $this->assertCount(1, $result['entities']);
        $this->assertSame('Mine', $result['entities'][0]->getName());
        $this->assertTrue($child->getId()?->equals($result['entities'][0]->getId()));
    }

    /** @return iterable<string, array{string}> */
    public static function filterDirections(): iterable
    {
        yield 'relation' => ['owner'];
        yield 'collection' => ['children'];
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('filterDirections')]
    public function associationFiltersMatchAnExactId(string $column): void
    {
        $owner = $this->owner('Wanted owner');
        $child = $this->child('Wanted child', $owner);
        $this->child('Decoy child', $this->owner('Decoy owner'));

        [$class, $value, $expected] = $column === 'owner'
            ? [UlidEntity::class, (string) $owner->getId(), 'Wanted child']
            : [UuidEntity::class, (string) $child->getId(), 'Wanted owner'];

        $component = $this->createLiveComponent('K:Admin:EntityList', [
            'entityClass' => $class,
            'entityShortClass' => substr((string) strrchr($class, '\\'), 1),
            'columnFilters' => [$column => $value],
        ]);
        $list = $component->component();
        $this->assertInstanceOf(EntityList::class, $list);

        $names = array_map(static fn (object $e): string => EntityHelper::getEntityLabel($e), $list->getEntities());
        $this->assertSame([$expected], array_values($names));
    }

    private function submitFirstForm(string $pageUrl, string $action): void
    {
        /** @var KernelBrowser $client */
        $client = self::getContainer()->get('test.client');
        $client->disableReboot();
        $form = $client->request('GET', $pageUrl)->filter('form[action="' . $action . '"]');
        $this->assertGreaterThan(0, $form->count(), 'No form posting to ' . $action);

        $client->submit($form->first()->form());

        $this->assertTrue($client->getResponse()->isRedirect(), (string) $client->getResponse()->getStatusCode());
    }

    private function owner(string $name): UuidEntity
    {
        $entity = (new UuidEntity())->setName($name);
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    private function child(string $name, UuidEntity $owner): UlidEntity
    {
        $entity = (new UlidEntity())->setName($name)->setOwner($owner);
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    private function handle(string $url): \Symfony\Component\HttpFoundation\Response
    {
        $kernel = self::$kernel;
        self::assertNotNull($kernel);

        return $kernel->handle(Request::create($url));
    }

    private function get(string $url): int
    {
        return $this->handle($url)->getStatusCode();
    }
}
