<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\AdminBundle\DataSource\DoctrineRelatedColumnProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnAttributeProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnTypeMapper;
use Kachnitel\AdminBundle\DataSource\DoctrineCustomColumnProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\DataSource\DoctrineFilterConverter;
use Kachnitel\AdminBundle\DataSource\DoctrineItemValueResolver;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Kachnitel\DataSourceContracts\FilterMetadata;

#[PHPUnit\Group('custom-columns')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class DoctrineDataSourceCustomColumnTest extends TestCase
{
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $em;

    /** @var FilterMetadataProvider&MockObject */
    private FilterMetadataProvider $filterMetadataProvider;

    /** @var ClassMetadata<object>&MockObject */
    private ClassMetadata $metadata;

    /** @var DoctrineCustomColumnProvider&MockObject */
    private DoctrineCustomColumnProvider $customColumnProvider;

    /** @var DoctrineColumnAttributeProvider&MockObject */
    private DoctrineColumnAttributeProvider $columnAttrProvider;

    /** @var DoctrineColumnTypeMapper&MockObject */
    private DoctrineColumnTypeMapper $columnTypeMapper;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->filterMetadataProvider = $this->createMock(FilterMetadataProvider::class);
        $this->metadata = $this->createMock(ClassMetadata::class);
        $this->customColumnProvider = $this->createMock(DoctrineCustomColumnProvider::class);

        $this->columnAttrProvider = $this->createMock(DoctrineColumnAttributeProvider::class);
        $this->columnAttrProvider->method('getColumnAttributes')->willReturn([]);
        $this->columnAttrProvider->method('getGroupAttributes')->willReturn([]);

        $this->columnTypeMapper = $this->createMock(DoctrineColumnTypeMapper::class);
        $this->columnTypeMapper->method('getColumnType')->willReturn('string');

        $this->em->method('getClassMetadata')
            // ->with(TestEntity::class)
            ->willReturn($this->metadata);

        $this->filterMetadataProvider->method('getFilters')->willReturn([]);
    }

    private function createDataSource(
        ?Admin $admin = null,
        ?DoctrineRelatedColumnProvider $relatedColumns = null,
        ?EntityListQueryService $queryService = null,
    ): DoctrineDataSource
    {
        return new DoctrineDataSource(
            entityClass: TestEntity::class,
            adminAttribute: $admin ?? new Admin(),
            em: $this->em,
            queryService: $queryService ?? $this->createStub(EntityListQueryService::class),
            filterMetadataProvider: $this->filterMetadataProvider,
            customColumnProvider: $this->customColumnProvider,
            columnAttributeProvider: $this->columnAttrProvider,
            columnTypeMapper: $this->columnTypeMapper,
            filterConverter: new DoctrineFilterConverter(),
            itemValueResolver: new DoctrineItemValueResolver(),
            relatedColumns: $relatedColumns ?? $this->createStub(DoctrineRelatedColumnProvider::class),
        );
    }

    #[PHPUnit\Test]
    public function getColumnsAppendsCustomColumnsAfterDoctrineColumns(): void
    {
        $this->em->expects($this->once())->method('getClassMetadata')->with(TestEntity::class);

        $this->metadata->method('getFieldNames')->willReturn(['id', 'name']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $customMeta = new ColumnMetadata(
            name: 'fullName',
            label: 'Full Name',
            type: 'custom',
            sortable: false,
            template: 'admin/cols/full_name.html.twig',
        );
        $this->customColumnProvider->method('getCustomColumns')->willReturn(['fullName' => $customMeta]);

        $dataSource = $this->createDataSource();
        $columns = $dataSource->getColumns();

        $keys = array_keys($columns);
        $this->assertSame(['id', 'name', 'fullName'], $keys);
    }

    #[PHPUnit\Test]
    public function getColumnsUsesCustomColumnMetadataDirectly(): void
    {
        $this->em->expects($this->once())->method('getClassMetadata')->with(TestEntity::class);

        $this->metadata->method('getFieldNames')->willReturn(['id', 'badge']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $customMeta = new ColumnMetadata('badge', 'Badge', 'custom', false, 'badge.html.twig');
        $this->customColumnProvider->method('getCustomColumns')->willReturn(['badge' => $customMeta]);

        $dataSource = $this->createDataSource();
        $columns = $dataSource->getColumns();

        $this->assertCount(2, $columns);
        $this->assertSame($customMeta, $columns['badge']);
    }

    #[PHPUnit\Test]
    public function getItemValueReturnsNullForCustomColumn(): void
    {
        $this->em->expects($this->never())->method('getClassMetadata');

        $customMeta = new ColumnMetadata('fullName', 'Full Name', 'custom', false, 'full_name.html.twig');
        $this->customColumnProvider->method('getCustomColumns')->willReturn(['fullName' => $customMeta]);

        $dataSource = $this->createDataSource();

        $entity = new TestEntity();
        $entity->setName('Alice');

        $value = $dataSource->getItemValue($entity, 'fullName');

        $this->assertNull($value);
    }

    #[PHPUnit\Test]
    public function getItemValueReturnsNormalValueForDoctrineColumn(): void
    {
        $this->em->expects($this->once())->method('getClassMetadata')->with(TestEntity::class);

        $this->customColumnProvider->method('getCustomColumns')->willReturn([]);

        $this->metadata->method('hasField')->willReturnCallback(fn (string $f): bool => $f === 'name');
        $this->metadata->method('hasAssociation')->willReturn(false);
        $this->metadata->expects($this->once())->method('getFieldValue')->with($this->anything(), 'name')->willReturn('Bob');

        $dataSource = $this->createDataSource();

        $entity = new TestEntity();
        $value = $dataSource->getItemValue($entity, 'name');

        $this->assertSame('Bob', $value);
    }

    #[PHPUnit\Test]
    public function customColumnWithASortFieldIsCheckedAgainstIt(): void
    {
        $declared = new ColumnMetadata('owner', 'Owner', 'custom', true, 'owner.html.twig');
        $checked = new ColumnMetadata('owner', 'Owner', 'custom', false, 'owner.html.twig');
        $this->metadata->method('getFieldNames')->willReturn([]);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->customColumnProvider->method('getCustomColumns')->willReturn(['owner' => $declared]);
        $this->customColumnProvider->method('getSortFields')->willReturn(['owner' => 'order.owner']);
        $relatedColumns = $this->createMock(DoctrineRelatedColumnProvider::class);
        $relatedColumns->expects($this->once())->method('checkSortField')
            ->with(TestEntity::class, $declared, 'order.owner')
            ->willReturn($checked);

        $columns = $this->createDataSource(relatedColumns: $relatedColumns)->getColumns();

        $this->assertSame($checked, $columns['owner']);
    }

    #[PHPUnit\Test]
    public function queryFiltersAndSortsACustomColumnThroughItsSortField(): void
    {
        $this->metadata->method('getFieldNames')->willReturn([]);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->customColumnProvider->method('getCustomColumns')->willReturn([]);
        $this->customColumnProvider->method('getSortFields')->willReturn(['owner' => 'order.owner']);
        $relatedColumns = $this->createStub(DoctrineRelatedColumnProvider::class);
        $relatedColumns->method('getFilters')->willReturn(['owner' => FilterMetadata::text('owner')]);
        $queryService = $this->createMock(EntityListQueryService::class);
        $queryService->expects($this->once())->method('getEntities')->willReturnCallback(
            function (mixed ...$arguments): array {
                // Positional order of EntityListQueryService::getEntities()
                $filterMetadata = $arguments[4];
                self::assertIsArray($filterMetadata);
                self::assertIsArray($filterMetadata['owner']);
                self::assertSame('order.owner', $filterMetadata['owner']['path'] ?? null);
                self::assertSame('order.owner', $arguments[5]);

                return ['entities' => [], 'total' => 0, 'page' => 1];
            },
        );

        $this->createDataSource(relatedColumns: $relatedColumns, queryService: $queryService)
            ->query('', [], 'owner', 'ASC', 1, 20);
    }

    #[PHPUnit\Test]
    public function excludedColumnsAreLeftOutOfAutoDetection(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['id', 'secret']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');
        $this->customColumnProvider->method('getCustomColumns')->willReturn([]);

        $columns = $this->createDataSource(new Admin(excludeColumns: ['secret']))->getColumns();

        $this->assertSame(['id'], array_keys($columns));
    }

    #[PHPUnit\Test]
    public function itemIdMustBeAnIntegerOrString(): void
    {
        $this->metadata->method('getSingleIdentifierFieldName')->willReturn('id');
        $this->metadata->method('getFieldValue')->willReturn(null);

        $this->expectException(\UnexpectedValueException::class);

        $this->createDataSource()->getItemId(new TestEntity());
    }
}
