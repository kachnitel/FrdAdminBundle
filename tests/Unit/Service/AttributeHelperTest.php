<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\AttributeHelper;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

final class AttributeHelperTest extends TestCase
{
    #[PHPUnit\Test]
    public function getAttributeReturnsAttributeFromClass(): void
    {
        $result = AttributeHelper::getAttribute(TestEntityWithAttribute::class, TestAttribute::class);

        $this->assertInstanceOf(TestAttribute::class, $result);
        $this->assertSame('test_value', $result->value);
    }

    #[PHPUnit\Test]
    public function getAttributesReturnsAllClassAttributesInDeclarationOrder(): void
    {
        $result = AttributeHelper::getAttributes(TestEntityWithMultipleAttributes::class, TestAttribute::class);

        $this->assertSame(['first', 'second'], array_map(
            static fn (TestAttribute $attribute): string => $attribute->value,
            $result,
        ));
    }

    #[PHPUnit\Test]
    public function getPropertyAttributesReturnsAllPropertyAttributesInDeclarationOrder(): void
    {
        $result = AttributeHelper::getPropertyAttributes(
            TestEntityWithMultiplePropertyAttributes::class,
            'name',
            TestAttribute::class,
        );

        $this->assertSame(['first', 'second'], array_map(
            static fn (TestAttribute $attribute): string => $attribute->value,
            $result,
        ));
    }

    #[PHPUnit\Test]
    public function getAttributeReturnsAttributeFromObject(): void
    {
        $entity = new TestEntityWithAttribute();
        $result = AttributeHelper::getAttribute($entity, TestAttribute::class);

        $this->assertInstanceOf(TestAttribute::class, $result);
        $this->assertSame('test_value', $result->value);
    }

    #[PHPUnit\Test]
    public function getAttributeReturnsNullWhenAttributeNotPresent(): void
    {
        $result = AttributeHelper::getAttribute(TestEntityWithoutAttribute::class, TestAttribute::class);

        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Tests\Unit\Service\TestAttribute::class, $result);
    }

    #[PHPUnit\Test]
    public function getAttributeReturnsNullForNonExistentClass(): void
    {
        $result = AttributeHelper::getAttribute('NonExistent\\Class\\Name', TestAttribute::class);

        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Tests\Unit\Service\TestAttribute::class, $result);
    }

    #[PHPUnit\Test]
    public function getPropertyAttributeReturnsAttributeFromProperty(): void
    {
        $result = AttributeHelper::getPropertyAttribute(
            TestEntityWithPropertyAttribute::class,
            'name',
            TestAttribute::class
        );

        $this->assertInstanceOf(TestAttribute::class, $result);
        $this->assertSame('property_value', $result->value);
    }

    #[PHPUnit\Test]
    public function getPropertyAttributeReturnsAttributeFromObjectProperty(): void
    {
        $entity = new TestEntityWithPropertyAttribute();
        $result = AttributeHelper::getPropertyAttribute($entity, 'name', TestAttribute::class);

        $this->assertInstanceOf(TestAttribute::class, $result);
        $this->assertSame('property_value', $result->value);
    }

    #[PHPUnit\Test]
    public function getPropertyAttributeReturnsNullWhenAttributeNotPresent(): void
    {
        $result = AttributeHelper::getPropertyAttribute(
            TestEntityWithPropertyAttribute::class,
            'description',
            TestAttribute::class
        );

        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Tests\Unit\Service\TestAttribute::class, $result);
    }

    #[PHPUnit\Test]
    public function getPropertyAttributeReturnsNullForNonExistentClass(): void
    {
        $result = AttributeHelper::getPropertyAttribute(
            'NonExistent\\Class\\Name',
            'property',
            TestAttribute::class
        );

        $this->assertNotInstanceOf(\Kachnitel\AdminBundle\Tests\Unit\Service\TestAttribute::class, $result);
    }
}

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class TestAttribute
{
    public function __construct(public string $value = '') {}
}

#[TestAttribute(value: 'test_value')]
class TestEntityWithAttribute {}

class TestEntityWithoutAttribute {}

class TestEntityWithPropertyAttribute
{
    #[TestAttribute(value: 'property_value')]
    public string $name = '';

    public string $description = '';
}

#[TestAttribute(value: 'first')]
#[TestAttribute(value: 'second')]
class TestEntityWithMultipleAttributes {}

class TestEntityWithMultiplePropertyAttributes
{
    #[TestAttribute(value: 'first')]
    #[TestAttribute(value: 'second')]
    public string $name = '';
}
