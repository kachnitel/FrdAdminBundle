<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DataSource;

use Kachnitel\AdminBundle\DataSource\DoctrineRelatedColumnProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminColumn;
use Kachnitel\AdminBundle\Attribute\AdminColumnGroup;
use Kachnitel\DataSourceContracts\ColumnGroup;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnAttributeProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineColumnTypeMapper;
use Kachnitel\AdminBundle\DataSource\DoctrineCustomColumnProvider;
use Kachnitel\AdminBundle\DataSource\DoctrineDataSource;
use Kachnitel\AdminBundle\DataSource\DoctrineFilterConverter;
use Kachnitel\AdminBundle\DataSource\DoctrineItemValueResolver;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('composite-columns')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class DoctrineDataSourceColumnGroupConfigTest extends TestCase
{
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $em;
    /** @var FilterMetadataProvider&MockObject */
    private FilterMetadataProvider $filterProvider;
    /** @var ClassMetadata<object>&MockObject */
    private ClassMetadata $metadata;
    /** @var DoctrineCustomColumnProvider&MockObject */
    private DoctrineCustomColumnProvider $customColumnProvider;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->filterProvider = $this->createMock(FilterMetadataProvider::class);
        $this->metadata = $this->createMock(ClassMetadata::class);
        $this->customColumnProvider = $this->createMock(DoctrineCustomColumnProvider::class);

        $this->em->method('getClassMetadata')->willReturn($this->metadata);
        $this->filterProvider->method('getFilters')->willReturn([]);
        $this->customColumnProvider->method('getCustomColumns')->willReturn([]);
    }

    /**
     * @param array<string, AdminColumn>      $columnAttributes
     * @param array<string, AdminColumnGroup> $groupAttributes
     */
    private function createDataSource(
        array $columnAttributes = [],
        array $groupAttributes = [],
    ): DoctrineDataSource {
        $columnAttrProvider = $this->createMock(DoctrineColumnAttributeProvider::class);
        $columnAttrProvider->method('getColumnAttributes')->willReturn($columnAttributes);
        $columnAttrProvider->method('getGroupAttributes')->willReturn($groupAttributes);
        $buildColumns = function (array $cols, array $attrs): array {
            $typedColumns = [];
            foreach ($cols as $name => $metadata) {
                if (is_string($name) && $metadata instanceof ColumnMetadata) {
                    $typedColumns[$name] = $metadata;
                }
            }

            $typedAttributes = [];
            foreach ($attrs as $id => $attribute) {
                if (is_string($id) && $attribute instanceof AdminColumnGroup) {
                    $typedAttributes[$id] = $attribute;
                }
            }

            return (new DoctrineColumnAttributeProvider())->build($typedColumns, $typedAttributes);
        };
        $columnAttrProvider->method('build')->willReturnCallback($buildColumns);

        $columnTypeMapper = $this->createMock(DoctrineColumnTypeMapper::class);
        $columnTypeMapper->method('getColumnType')->willReturn('string');

        return new DoctrineDataSource(
            entityClass: 'App\\Entity\\Dummy', // @phpstan-ignore argument.type
            adminAttribute: new Admin(),
            em: $this->em,
            queryService: $this->createStub(\Kachnitel\AdminBundle\Service\EntityListQueryService::class),
            filterMetadataProvider: $this->filterProvider,
            customColumnProvider: $this->customColumnProvider,
            columnAttributeProvider: $columnAttrProvider,
            columnTypeMapper: $columnTypeMapper,
            filterConverter: new DoctrineFilterConverter(),
            itemValueResolver: new DoctrineItemValueResolver(),
            relatedColumns: $this->createStub(DoctrineRelatedColumnProvider::class),
        );
    }

    #[PHPUnit\Test]
    public function columnGroupDefaultsToTextHeader(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['firstName', 'lastName']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $slots = $this->createDataSource(columnAttributes: [
            'firstName' => new AdminColumn(group: 'name'),
            'lastName'  => new AdminColumn(group: 'name'),
        ])->getColumnGroups();

        /** @var ColumnGroup $group */
        $group = $slots[0];
        $this->assertSame(ColumnGroup::SUB_LABELS_SHOW, $group->subLabels);
        $this->assertSame(ColumnGroup::HEADER_TEXT, $group->header);
    }

    #[PHPUnit\Test]
    public function collapsibleConfigIsApplied(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['firstName', 'lastName']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $slots = $this->createDataSource(
            columnAttributes: [
                'firstName' => new AdminColumn(group: 'name'),
                'lastName'  => new AdminColumn(group: 'name'),
            ],
            groupAttributes: [
                'name' => new AdminColumnGroup(
                    id: 'name',
                    subLabels: ColumnGroup::SUB_LABELS_ICON,
                    header: ColumnGroup::HEADER_COLLAPSIBLE,
                ),
            ],
        )->getColumnGroups();

        /** @var ColumnGroup $group */
        $group = $slots[0];
        $this->assertSame(ColumnGroup::SUB_LABELS_ICON, $group->subLabels);
        $this->assertSame(ColumnGroup::HEADER_COLLAPSIBLE, $group->header);
    }

    #[PHPUnit\Test]
    public function fullConfigIsApplied(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['city', 'country']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $slots = $this->createDataSource(
            columnAttributes: [
                'city'    => new AdminColumn(group: 'address'),
                'country' => new AdminColumn(group: 'address'),
            ],
            groupAttributes: [
                'address' => new AdminColumnGroup(
                    id: 'address',
                    header: ColumnGroup::HEADER_FULL,
                ),
            ],
        )->getColumnGroups();

        /** @var ColumnGroup $group */
        $group = $slots[0];
        $this->assertSame(ColumnGroup::HEADER_FULL, $group->header);
    }

    #[PHPUnit\Test]
    public function configIsPreservedWhenSubsequentMemberIsAppended(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['firstName', 'email', 'lastName']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $slots = $this->createDataSource(
            columnAttributes: [
                'firstName' => new AdminColumn(group: 'name'),
                'lastName'  => new AdminColumn(group: 'name'),
            ],
            groupAttributes: [
                'name' => new AdminColumnGroup(
                    id: 'name',
                    subLabels: ColumnGroup::SUB_LABELS_HIDDEN,
                    header: ColumnGroup::HEADER_COLLAPSIBLE,
                ),
            ],
        )->getColumnGroups();

        $groupSlot = array_values(array_filter($slots, fn ($s) => $s instanceof ColumnGroup))[0];
        /** @var ColumnGroup $groupSlot */
        $this->assertSame(ColumnGroup::SUB_LABELS_HIDDEN, $groupSlot->subLabels);
        $this->assertSame(ColumnGroup::HEADER_COLLAPSIBLE, $groupSlot->header);
        $this->assertArrayHasKey('firstName', $groupSlot->columns);
        $this->assertArrayHasKey('lastName', $groupSlot->columns);
    }

    #[PHPUnit\Test]
    public function unconfiguredGroupGetsDefaultTextHeader(): void
    {
        $this->metadata->method('getFieldNames')->willReturn(['city', 'country']);
        $this->metadata->method('getAssociationNames')->willReturn([]);
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $slots = $this->createDataSource(
            columnAttributes: [
                'city'    => new AdminColumn(group: 'address'),
                'country' => new AdminColumn(group: 'address'),
            ],
        )->getColumnGroups();

        /** @var ColumnGroup $group */
        $group = $slots[0];
        $this->assertSame(ColumnGroup::SUB_LABELS_SHOW, $group->subLabels);
        $this->assertSame(ColumnGroup::HEADER_TEXT, $group->header);
    }
}
