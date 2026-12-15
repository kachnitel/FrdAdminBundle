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
    private AttributeHelper $helper;

    protected function setUp(): void
    {
        $this->helper = new AttributeHelper();
    }

    #[PHPUnit\Test]
    public function unknownClassStringYieldsNullForBothLookups(): void
    {
        $this->assertNull($this->helper->getAttribute('No\\Such\\Class', Admin::class));
        $this->assertNull($this->helper->getPropertyAttribute('No\\Such\\Class', 'x', AdminColumn::class));
    }

    #[PHPUnit\Test]
    public function readsClassAttributeFromObjectAndFromClassString(): void
    {
        $fromObject = $this->helper->getAttribute(new AttributeHelperFixture(), Admin::class);
        $fromString = $this->helper->getAttribute(AttributeHelperFixture::class, Admin::class);

        $this->assertInstanceOf(Admin::class, $fromObject);
        $this->assertSame('Fixture', $fromObject->getLabel());
        $this->assertSame('Fixture', $fromString?->getLabel());
    }

    #[PHPUnit\Test]
    public function readsPropertyAttributeFromObjectAndFromClassString(): void
    {
        $this->assertFalse($this->helper->getPropertyAttribute(new AttributeHelperFixture(), 'name', AdminColumn::class)?->editable);
        $this->assertFalse($this->helper->getPropertyAttribute(AttributeHelperFixture::class, 'name', AdminColumn::class)?->editable);
    }

    #[PHPUnit\Test]
    public function missingAttributeYieldsNull(): void
    {
        $this->assertNull($this->helper->getAttribute(\stdClass::class, Admin::class));
    }

    #[PHPUnit\Test]
    public function unknownPropertyStillThrows(): void
    {
        $this->expectException(\ReflectionException::class);

        $this->helper->getPropertyAttribute(AttributeHelperFixture::class, 'missing', AdminColumn::class);
    }
}

#[Admin(label: 'Fixture')]
class AttributeHelperFixture
{
    #[AdminColumn(editable: false)]
    private string $name = '';
}
