<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Service\Traits\FieldFilterConfigTrait;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use Kachnitel\AdminBundle\Utils\Text;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Kachnitel\AdminBundle\Tests\Fixtures\TestStatus;

#[PHPUnit\CoversMethod(FilterMetadataProvider::class, 'getFilterForProperty')]
#[PHPUnit\UsesClass(Text::class)]
#[PHPUnit\UsesClass(ColumnFilter::class)]
#[PHPUnit\UsesClass(FilterMetadataProvider::class)]
#[PHPUnit\UsesTrait(FieldFilterConfigTrait::class)]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getColumnFilterAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getPropertyAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'hasColumnFilterAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'hasPropertyAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'resolveRealClass')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getClassName')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getRealClass')]
#[PHPUnit\UsesMethod(PropertyReflection::class, 'all')]
#[PHPUnit\UsesMethod(PropertyReflection::class, 'find')]
#[PHPUnit\UsesMethod(PropertyReflection::class, 'get')]
#[PHPUnit\Group('collection-url')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class FilterMetadataProviderGetFilterForPropertyTest extends TestCase
{
    /** @var ClassMetadata<object>&MockObject */
    private ClassMetadata $metadata;

    private FilterMetadataProvider $provider;

    protected function setUp(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        /** @var ClassMetadata<object>&MockObject $metadata */
        $metadata = $this->createMock(ClassMetadata::class);
        $this->metadata = $metadata;

        $em->method('getClassMetadata')->willReturn($this->metadata);

        $this->provider = new FilterMetadataProvider($em);
    }

    #[PHPUnit\Test]
    public function testReturnsNullForNonExistentProperty(): void
    {
        $this->metadata->method('hasField')->willReturn(false);
        $this->metadata->method('hasAssociation')->willReturn(false);

        $result = $this->provider->getFilterForProperty(
            FilterPropertyEntity::class,
            'nonExistentProperty'
        );

        $this->assertNull($result);
    }

    #[PHPUnit\Test]
    public function testReturnsNullWhenFilteringExplicitlyDisabled(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('hasAssociation')->willReturn(false);
        $this->metadata->method('isCollectionValuedAssociation')->willReturn(false);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $result = $this->provider->getFilterForProperty(
            FilterPropertyEntity::class,
            'disabledField'
        );

        $this->assertNull($result);
    }

    #[PHPUnit\Test]
    public function testReturnsFilterConfigForFieldWithExplicitAttribute(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('hasAssociation')->willReturn(false);
        $this->metadata->method('isCollectionValuedAssociation')->willReturn(false);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $result = $this->provider->getFilterForProperty(
            FilterPropertyEntity::class,
            'namedField'
        );

        $this->assertIsArray($result);
        $this->assertSame('text', $result['type']);
    }

    #[PHPUnit\Test]
    public function testReturnsAutoDetectedFilterConfigForFieldWithNoAttribute(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('hasAssociation')->willReturn(false);
        $this->metadata->method('isCollectionValuedAssociation')->willReturn(false);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $result = $this->provider->getFilterForProperty(
            FilterPropertyEntity::class,
            'bareField'
        );

        $this->assertIsArray($result);
        $this->assertSame('text', $result['type']);
        $this->assertTrue($result['enabled']);
    }

    #[PHPUnit\Test]
    public function testDateDoctrineTypesAreAutoDetected(): void
    {
        $types = [
            'dateField' => 'date',
            'dateImmutableField' => 'date_immutable',
            'datetimeField' => 'datetime',
            'datetimeImmutableField' => 'datetime_immutable',
            'datetimetzField' => 'datetimetz',
            'datetimetzImmutableField' => 'datetimetz_immutable',
            'timeField' => 'time',
            'timeImmutableField' => 'time_immutable',
        ];
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('hasAssociation')->willReturn(false);
        $this->metadata->method('isCollectionValuedAssociation')->willReturn(false);
        $this->metadata->method('getTypeOfField')->willReturnCallback(
            fn(string $field): string => $types[$field]
        );

        foreach ($types as $field => $doctrineType) {
            $result = $this->provider->getFilterForProperty(FilterPropertyEntity::class, $field);

            $this->assertIsArray($result, "Expected a filter for {$doctrineType}");
            $this->assertSame(ColumnFilter::TYPE_DATE, $result['type'], "Wrong filter type for {$doctrineType}");
            $this->assertSame('BETWEEN', $result['operator'], "Wrong operator for {$doctrineType}");
        }
    }

    #[PHPUnit\Test]
    public function testReturnsNullForCollectionAssociationWithoutAttribute(): void
    {
        $this->metadata->method('hasField')->willReturn(false);
        $this->metadata->method('hasAssociation')->willReturn(true);
        $this->metadata->method('isCollectionValuedAssociation')->willReturn(true);

        $result = $this->provider->getFilterForProperty(
            FilterPropertyEntity::class,
            'bareCollectionField'
        );

        // Collection associations are opt-in — no attribute means not filterable
        $this->assertNull($result);
    }

    #[PHPUnit\Test]
    public function testReturnsNullForAPropertyDoctrineDoesNotMap(): void
    {
        $this->metadata->method('hasField')->willReturn(false);
        $this->metadata->method('hasAssociation')->willReturn(false);

        $this->assertNull($this->provider->getFilterForProperty(FilterPropertyEntity::class, 'bareField'));
    }

    #[PHPUnit\Test]
    public function testAttributeOverridesOperatorAndPriority(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $result = $this->provider->getFilterForProperty(FilterPropertyEntity::class, 'overriddenField');

        $this->assertIsArray($result);
        $this->assertSame('=', $result['operator']);
        $this->assertSame(5, $result['priority']);
    }

    #[PHPUnit\Test]
    public function testExplicitEnumTypeTakesTheEnumClassFromThePropertyType(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');

        $result = $this->provider->getFilterForProperty(FilterPropertyEntity::class, 'enumField');

        $this->assertIsArray($result);
        $this->assertSame(TestStatus::class, $result['enumClass']);
    }

    #[PHPUnit\Test]
    public function testExplicitRelationTypeKeepsTheTargetClass(): void
    {
        $this->metadata->method('hasField')->willReturn(true);
        $this->metadata->method('hasAssociation')->willReturn(true);
        $this->metadata->method('getTypeOfField')->willReturn('string');
        $this->metadata->method('getAssociationTargetClass')->willReturn(FilterPropertyEntity::class);

        $result = $this->provider->getFilterForProperty(FilterPropertyEntity::class, 'relationField');

        $this->assertIsArray($result);
        $this->assertSame(ColumnFilter::TYPE_RELATION, $result['type']);
        $this->assertSame(FilterPropertyEntity::class, $result['targetClass']);
    }

    #[PHPUnit\Test]
    public function testSearchFieldThroughAMissingRelationIsDropped(): void
    {
        $this->metadata->method('hasField')->willReturnCallback(static fn (string $field): bool => $field !== 'searchedRelation');
        $this->metadata->method('hasAssociation')->willReturnCallback(static fn (string $field): bool => $field === 'searchedRelation');
        $this->metadata->method('getAssociationTargetClass')->willReturn(FilterPropertyEntity::class);

        $result = $this->provider->getFilterForProperty(FilterPropertyEntity::class, 'searchedRelation');

        $this->assertIsArray($result);
        $this->assertSame(['namedField'], $result['searchFields']);
    }
}

// ── Inline fixtures ────────────────────────────────────────────────────────────

/**
 * Inline fixture class carrying the various ColumnFilter scenarios.
 * Uses real attributes so ReflectionProperty reads them correctly.
 */
class FilterPropertyEntity
{
    /** Auto-detected (no attribute) */
    public string $bareField = '';

    public string $dateField = '';
    public string $dateImmutableField = '';
    public string $datetimeField = '';
    public string $datetimeImmutableField = '';
    public string $datetimetzField = '';
    public string $datetimetzImmutableField = '';
    public string $timeField = '';
    public string $timeImmutableField = '';

    /**
     * Auto-detected collection (no attribute — opt-in required)
     *
     * @var array<int, string>
     */
    public array $bareCollectionField = [];

    /** Explicitly named filter */
    #[ColumnFilter(type: ColumnFilter::TYPE_TEXT)]
    public string $namedField = '';

    /** Explicitly disabled */
    #[ColumnFilter(enabled: false)]
    public string $disabledField = '';

    #[ColumnFilter(operator: '=', priority: 5)]
    public string $overriddenField = '';

    #[ColumnFilter(type: ColumnFilter::TYPE_ENUM)]
    public ?TestStatus $enumField = null;

    #[ColumnFilter(type: ColumnFilter::TYPE_RELATION)]
    public ?self $relationField = null;

    #[ColumnFilter(type: ColumnFilter::TYPE_RELATION, searchFields: ['namedField', 'missing.label'])]
    public ?self $searchedRelation = null;
}
