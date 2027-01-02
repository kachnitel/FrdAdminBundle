<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\ArchivableEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\ArchivableNoBatchEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\BatchDeletableDataSource;
use Kachnitel\AdminBundle\Tests\Fixtures\EntityWithBatchActions;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use Kachnitel\AdminBundle\Twig\Components\EntityList;
use PHPUnit\Framework\Attributes as PHPUnit;

/** Batch delete is only offered where it can work: Doctrine data sources. */
#[PHPUnit\Group('batch-actions')]
final class EntityListBatchDeleteDataSourceTest extends ComponentTestCase
{
    protected static function getKernelClass(): string
    {
        return BatchDeleteDataSourceTestKernel::class;
    }

    public function testSourceWithoutInterfaceGetsNoBatchUi(): void
    {
        $testComponent = $this->createLiveComponent('K:Admin:EntityList', ['dataSourceId' => 'flag-only']);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertFalse($component->canBatchDelete());
        $this->assertFalse($component->canBatchSelect());
        $this->assertStringNotContainsString('Delete Selected', (string) $testComponent->render());
    }

    public function testSourceWithoutDeleteActionGetsNoDeleteButton(): void
    {
        $testComponent = $this->createLiveComponent('K:Admin:EntityList', ['dataSourceId' => 'sync-only']);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertFalse($component->canBatchDelete());
        $this->assertTrue($component->canBatchSelect());

        $rendered = (string) $testComponent->render();
        $this->assertStringContainsString('Sync Selected', $rendered);
        $this->assertStringNotContainsString('Delete Selected', $rendered);
    }

    public function testProviderActionsEnableSelectionWithoutSourceActions(): void
    {
        $testComponent = $this->createLiveComponent('K:Admin:EntityList', [
            'dataSourceId' => 'flag-only',
            'entityClass' => ArchivableEntity::class,
            'entityShortClass' => 'ArchivableEntity',
        ]);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertFalse($component->canBatchDelete());
        $this->assertTrue($component->canBatchSelect());

        $rendered = (string) $testComponent->render();
        $this->assertStringContainsString('Archive Selected', $rendered);
        $this->assertStringContainsString('data-batch-select-target="checkbox"', $rendered);
        $this->assertStringNotContainsString('Delete Selected', $rendered);
    }

    public function testConfiguredActionsShowWithoutEnableBatchActions(): void
    {
        $this->persist(new ArchivableEntity());

        $testComponent = $this->createLiveComponent('K:Admin:EntityList', [
            'entityClass' => ArchivableEntity::class,
            'entityShortClass' => 'ArchivableEntity',
        ]);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertTrue($component->canBatchSelect());
        $this->assertFalse($component->canBatchDelete());

        $rendered = (string) $testComponent->render();
        $this->assertStringContainsString('Archive Selected', $rendered);
        $this->assertStringContainsString('data-batch-select-target="checkbox"', $rendered);
        $this->assertStringNotContainsString('Delete Selected', $rendered);
    }

    public function testExplicitlyDisabledBatchActionsHideConfiguredActions(): void
    {
        $this->persist(new ArchivableNoBatchEntity());

        $testComponent = $this->createLiveComponent('K:Admin:EntityList', [
            'entityClass' => ArchivableNoBatchEntity::class,
            'entityShortClass' => 'ArchivableNoBatchEntity',
        ]);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertSame([], $component->getProviderBatchActions());
        $this->assertFalse($component->canBatchSelect());

        $rendered = (string) $testComponent->render();
        $this->assertStringNotContainsString('Archive Selected', $rendered);
        $this->assertStringNotContainsString('data-batch-select-target="checkbox"', $rendered);
    }

    public function testCustomProviderActionsEnableSelectionWithoutSourceActions(): void
    {
        $testComponent = $this->createLiveComponent('K:Admin:EntityList', [
            'dataSourceId' => 'flag-only',
            'entityClass' => EntityWithBatchActions::class,
            'entityShortClass' => 'EntityWithBatchActions',
        ]);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertFalse($component->canBatchDelete());
        $this->assertTrue($component->canBatchSelect());

        $rendered = (string) $testComponent->render();
        $this->assertStringContainsString('Activate Selected', $rendered);
        $this->assertStringContainsString('data-batch-select-target="checkbox"', $rendered);
        $this->assertStringNotContainsString('Delete Selected', $rendered);
    }

    public function testSourceWithInterfaceOffersItsActions(): void
    {
        $testComponent = $this->createLiveComponent('K:Admin:EntityList', ['dataSourceId' => 'batch-deletable']);

        $rendered = (string) $testComponent->render();

        $this->assertStringContainsString('Delete Selected', $rendered);
        $this->assertStringContainsString('Sync Selected', $rendered);
    }

    public function testDeleteIsExecutedBySourceWithExistingRowsOnly(): void
    {
        BatchDeletableDataSource::$calls = [];

        $this->createLiveComponent('K:Admin:Action:Delete', [
            'dataSourceId' => 'batch-deletable',
            'selectedIds' => [1, 2, 99],
        ])->call('execute');

        $this->assertSame([['delete', [1, 2]]], BatchDeletableDataSource::$calls);
    }

    public function testCustomActionIsExecutedBySource(): void
    {
        BatchDeletableDataSource::$calls = [];

        $this->createLiveComponent('K:Admin:Action:DataSource', [
            'dataSourceId' => 'batch-deletable',
            'actionName' => 'sync',
            'selectedIds' => [3],
        ])->call('execute');

        $this->assertSame([['sync', [3]]], BatchDeletableDataSource::$calls);
    }

    public function testConfirmedDataSourceActionRendersGuardWithNoSelection(): void
    {
        $rendered = (string) $this->createLiveComponent('K:Admin:Action:DataSource', [
            'dataSourceId' => 'batch-deletable',
            'actionName' => 'sync',
            'selectedIds' => [],
        ])->render();

        $this->assertStringContainsString('disabled', $rendered);
        $this->assertStringContainsString('event.stopImmediatePropagation()', $rendered);
        $this->assertStringContainsString('Sync\\u00200\\u0020items\\u003F', $rendered);
    }

    public function testConfirmedDataSourceActionRendersGuardWithSelectedRows(): void
    {
        $rendered = (string) $this->createLiveComponent('K:Admin:Action:DataSource', [
            'dataSourceId' => 'batch-deletable',
            'actionName' => 'sync',
            'selectedIds' => [1, 2],
        ])->render();

        $this->assertStringContainsString('event.stopImmediatePropagation()', $rendered);
        $this->assertStringContainsString('Sync\\u00202\\u0020items\\u003F', $rendered);
    }

    public function testDoctrineListByDataSourceIdCanStillBatchDelete(): void
    {
        $entity = new TestEntity();
        $entity->setName('Entity');
        $this->persist($entity);

        $testComponent = $this->createLiveComponent('K:Admin:EntityList', ['dataSourceId' => 'TestEntity']);

        $component = $testComponent->component();
        $this->assertInstanceOf(EntityList::class, $component);
        $this->assertTrue($component->canBatchDelete());

        $rendered = (string) $testComponent->render();
        $this->assertStringContainsString('data-batch-select-target="checkbox"', $rendered);
        $this->assertStringContainsString('Delete Selected', $rendered);
    }

    private function persist(object $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }
}
