<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Form;

use Kachnitel\AdminBundle\Form\DynamicFormOptionsFactory;
use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(DynamicFormOptionsFactory::class)]
#[PHPUnit\Group('auto-form')]
final class DynamicFormOptionsFactoryTest extends TestCase
{
    public function testOtherFormTypeOnlyDisablesCsrf(): void
    {
        $options = DynamicFormOptionsFactory::buildOptions(
            'App\\Form\\CustomFormType',
            \stdClass::class,
            new \stdClass(),
        );

        $this->assertSame(['csrf_protection' => false], $options);
    }

    public function testDynamicFormTypeIncludesEntityInstance(): void
    {
        $entity = new \stdClass();

        $options = DynamicFormOptionsFactory::buildOptions(
            DynamicEntityFormType::class,
            \stdClass::class,
            $entity,
        );

        $this->assertSame([
            'csrf_protection' => false,
            'entity_class'    => \stdClass::class,
            'data_class'      => \stdClass::class,
            'is_root'         => true,
            'entity_instance' => $entity,
        ], $options);
    }

    public function testDynamicFormTypeOmitsMissingEntityInstance(): void
    {
        $options = DynamicFormOptionsFactory::buildOptions(
            DynamicEntityFormType::class,
            \stdClass::class,
        );

        $this->assertSame([
            'csrf_protection' => false,
            'entity_class'    => \stdClass::class,
            'data_class'      => \stdClass::class,
            'is_root'         => true,
        ], $options);
    }
}
