<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Service;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminColumn;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Pins the shared class-resolution preamble of AttributeHelper::getAttribute() and
 * getPropertyAttribute() (extracted into resolveRealClass()).
 */
#[PHPUnit\CoversClass(AttributeHelper::class)]
#[PHPUnit\UsesClass(ObjectHelper::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\UsesClass(AdminColumn::class)]
#[PHPUnit\UsesClass(PropertyReflection::class)]
#[PHPUnit\Group('attribute-helper')]
final class AttributeHelperClassResolutionTest extends TestCase
{
    #[PHPUnit\Test]
    public function unknownClassStringYieldsNullForBothLookups(): void
    {
        $this->assertNull(AttributeHelper::getAttribute('No\\Such\\Class', Admin::class));
        $this->assertNull(AttributeHelper::getPropertyAttribute('No\\Such\\Class', 'x', AdminColumn::class));
    }

    #[PHPUnit\Test]
    public function unknownClassStringReturnsEmptyResultsForCollectionAndPresenceLookups(): void
    {
        $class = 'No\\Such\\Class';

        $this->assertSame([], AttributeHelper::getAttributes($class, Admin::class));
        $this->assertFalse(AttributeHelper::hasAttribute($class, Admin::class));
        $this->assertSame([], AttributeHelper::getAttributeArguments($class, Admin::class));
        $this->assertSame([], AttributeHelper::getPropertyAttributes($class, 'x', AdminColumn::class));
        $this->assertFalse(AttributeHelper::hasPropertyAttribute($class, 'x', AdminColumn::class));
    }

    #[PHPUnit\Test]
    public function readsClassAttributeFromObjectAndFromClassString(): void
    {
        $fromObject = AttributeHelper::getAttribute(new AttributeHelperFixture(), Admin::class);
        $fromString = AttributeHelper::getAttribute(AttributeHelperFixture::class, Admin::class);

        $this->assertInstanceOf(Admin::class, $fromObject);
        $this->assertSame('Fixture', $fromObject->getLabel());
        $this->assertSame('Fixture', $fromString?->getLabel());
        $this->assertSame('Fixture', AttributeHelper::getAdminAttribute(AttributeHelperFixture::class)?->getLabel());
    }

    #[PHPUnit\Test]
    public function readsPropertyAttributeFromObjectAndFromClassString(): void
    {
        $this->assertFalse(AttributeHelper::getPropertyAttribute(new AttributeHelperFixture(), 'name', AdminColumn::class)?->editable);
        $this->assertFalse(AttributeHelper::getPropertyAttribute(AttributeHelperFixture::class, 'name', AdminColumn::class)?->editable);
        $this->assertFalse(AttributeHelper::getAdminColumnAttribute(AttributeHelperFixture::class, 'name')?->editable);
    }

    #[PHPUnit\Test]
    public function missingAttributeYieldsNull(): void
    {
        $this->assertNull(AttributeHelper::getAttribute(\stdClass::class, Admin::class));
    }

    #[PHPUnit\Test]
    public function unknownPropertyStillThrows(): void
    {
        $this->expectException(\ReflectionException::class);

        AttributeHelper::getPropertyAttribute(AttributeHelperFixture::class, 'missing', AdminColumn::class);
    }
}

#[Admin(label: 'Fixture')]
class AttributeHelperFixture
{
    #[AdminColumn(editable: false)]
    private string $name = '';
}
