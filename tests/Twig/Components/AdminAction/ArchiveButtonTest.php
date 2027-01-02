<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Twig\Components\AdminAction;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Kachnitel\AdminBundle\Tests\Fixtures\ArchivableEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\SoftDeleteEntity;
use Kachnitel\AdminBundle\Tests\Functional\ComponentTestCase;
use Kachnitel\AdminBundle\Twig\Components\AdminAction\ArchiveButton;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Kachnitel\AdminBundle\Tests\Fixtures\PermissiveObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use Kachnitel\AdminBundle\Archive\ArchiveEntityService;
use Kachnitel\AdminBundle\Archive\ArchiveService;

#[PHPUnit\Group('batch-actions')]
#[PHPUnit\Group('archive')]
final class ArchiveButtonTest extends ComponentTestCase
{
    public function testRendersDisabledButtonWhenNothingSelected(): void
    {
        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:Action:Archive',
            data: [
                'selectedIds'      => [],
                'entityClass'      => ArchivableEntity::class,
                'entityShortClass' => 'ArchivableEntity',
            ],
        );

        $rendered = (string) $testComponent->render();

        $this->assertStringContainsString('disabled', $rendered);
        $this->assertStringContainsString('Archive Selected (0)', $rendered);
        $this->assertStringContainsString('event.stopImmediatePropagation()', $rendered);
    }

    public function testRendersEnabledButtonWhenRowsSelected(): void
    {
        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:Action:Archive',
            data: [
                'selectedIds'      => [1, 2],
                'entityClass'      => ArchivableEntity::class,
                'entityShortClass' => 'ArchivableEntity',
            ],
        );

        $rendered = (string) $testComponent->render();

        $this->assertStringContainsString('Archive Selected (2)', $rendered);
        $this->assertStringNotContainsString(' disabled', $rendered);
        $this->assertStringContainsString('event.stopImmediatePropagation()', $rendered);
    }

    public function testExecuteSetsBooleanArchivedField(): void
    {
        $container = static::getContainer();
        /** @var ManagerRegistry $doctrine */
        $doctrine = $container->get('doctrine');
        /** @var EntityManagerInterface $em */
        $em = $doctrine->getManager();

        $e1 = new ArchivableEntity();
        $e1->setName('Alpha');
        $e2 = new ArchivableEntity();
        $e2->setName('Beta');
        $em->persist($e1);
        $em->persist($e2);
        $em->flush();

        $this->assertFalse($e1->isArchived());
        $this->assertFalse($e2->isArchived());

        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:Action:Archive',
            data: [
                'selectedIds'      => [$e1->getId()],
                'entityClass'      => ArchivableEntity::class,
                'entityShortClass' => 'ArchivableEntity',
            ],
        );

        $testComponent->call('execute');

        $em->clear();

        $refreshed1 = $em->find(ArchivableEntity::class, $e1->getId());
        $refreshed2 = $em->find(ArchivableEntity::class, $e2->getId());

        $this->assertTrue($refreshed1?->isArchived(), 'Archived entity should have archived=true');
        $this->assertFalse($refreshed2?->isArchived(), 'Untouched entity must not be archived');
    }

    public function testExecuteSetsNullableDatetimeField(): void
    {
        $container = static::getContainer();
        /** @var ManagerRegistry $doctrine */
        $doctrine = $container->get('doctrine');
        /** @var EntityManagerInterface $em */
        $em = $doctrine->getManager();

        $entity = new SoftDeleteEntity();
        $entity->setName('Soft-delete me');
        $em->persist($entity);
        $em->flush();

        $this->assertNotInstanceOf(\DateTimeImmutable::class, $entity->getDeletedAt());

        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:Action:Archive',
            data: [
                'selectedIds'      => [$entity->getId()],
                'entityClass'      => SoftDeleteEntity::class,
                'entityShortClass' => 'SoftDeleteEntity',
            ],
        );

        $testComponent->call('execute');

        $em->clear();

        $refreshed = $em->find(SoftDeleteEntity::class, $entity->getId());
        $this->assertInstanceOf(\DateTimeImmutable::class, $refreshed?->getDeletedAt());
    }

    public function testExecuteWithEmptyIdsDoesNothing(): void
    {
        $container = static::getContainer();
        /** @var ManagerRegistry $doctrine */
        $doctrine = $container->get('doctrine');
        /** @var EntityManagerInterface $em */
        $em = $doctrine->getManager();

        $entity = new ArchivableEntity();
        $entity->setName('Should stay unarchived');
        $em->persist($entity);
        $em->flush();

        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:Action:Archive',
            data: [
                'selectedIds'      => [],
                'entityClass'      => ArchivableEntity::class,
                'entityShortClass' => 'ArchivableEntity',
            ],
        );

        $testComponent->call('execute');

        $em->clear();
        $refreshed = $em->find(ArchivableEntity::class, $entity->getId());
        $this->assertFalse($refreshed?->isArchived());
    }

    public function testImplementsBatchActionComponentInterface(): void
    {
        $container = static::getContainer();
        $component = $container->get(ArchiveButton::class);

        $this->assertInstanceOf(
            \Kachnitel\AdminBundle\BatchAction\BatchActionComponentInterface::class,
            $component
        );
    }

    public function testExecuteIsDeniedWithoutArchivePermission(): void
    {
        $authChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->willReturn(false);
        $archiver = $this->createMock(ArchiveEntityService::class);
        $archiver->expects($this->never())->method('archive');

        $button = $this->button($authChecker, $archiver);

        $this->expectException(AccessDeniedException::class);
        $this->expectExceptionMessage('ADMIN_ARCHIVE on TestEntity');

        $button->execute();
    }

    public function testExecuteRejectsAnEntityWithoutArchiveConfiguration(): void
    {
        $authChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->willReturn(true);
        $archiver = $this->createMock(ArchiveEntityService::class);
        $archiver->expects($this->never())->method('archive');

        $button = $this->button($authChecker, $archiver);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Archive is not configured for TestEntity.');

        $button->execute();
    }

    /** A button with one row selected, on an entity that has no archive configuration. */
    private function button(AuthorizationCheckerInterface $authChecker, ArchiveEntityService $archiver): ArchiveButton
    {
        $button = new ArchiveButton(
            $this->createStub(ArchiveService::class),
            $archiver,
            $this->em,
            $authChecker,
            new PermissiveObjectAuthorizationChecker(),
        );
        $button->selectedIds = [1];
        $button->entityClass = TestEntity::class;
        $button->entityShortClass = 'TestEntity';

        return $button;
    }
}
