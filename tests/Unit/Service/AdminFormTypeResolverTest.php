<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Service\AdminFormTypeResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormRegistryInterface;

#[PHPUnit\Group('form-type-resolver')]
final class AdminFormTypeResolverTest extends TestCase
{
    private const CONVENTIONAL = 'App\\Form\\ProductFormType';

    private const CUSTOM = 'App\\Form\\CustomType';

    #[PHPUnit\Test]
    public function attributeFormTypeWinsOverEveryFallback(): void
    {
        $resolver = $this->resolver(\stdClass::class, self::CUSTOM, [self::CUSTOM, self::CONVENTIONAL]);

        self::assertSame(self::CUSTOM, $resolver->resolve('Product'));
        self::assertTrue($resolver->isAvailable('Product'));
    }

    #[PHPUnit\Test]
    public function unregisteredAttributeFormTypeIsUnavailableWithoutFallingBack(): void
    {
        $resolver = $this->resolver(\stdClass::class, self::CUSTOM, [self::CONVENTIONAL, DynamicEntityFormType::class]);

        self::assertFalse($resolver->isAvailable('Product'));
    }

    #[PHPUnit\Test]
    public function conventionalTypeIsUsedWhenRegistered(): void
    {
        $resolver = $this->resolver(\stdClass::class, null, [self::CONVENTIONAL]);

        self::assertSame(self::CONVENTIONAL, $resolver->resolve('Product'));
        self::assertTrue($resolver->isAvailable('Product'));
    }

    #[PHPUnit\Test]
    public function knownEntityFallsBackToTheDynamicType(): void
    {
        $resolver = $this->resolver(\stdClass::class, null, [DynamicEntityFormType::class]);

        self::assertSame(DynamicEntityFormType::class, $resolver->resolve('Product'));
        self::assertTrue($resolver->isAvailable('Product'));
    }

    #[PHPUnit\Test]
    public function knownEntityWithNoRegisteredTypeIsUnavailable(): void
    {
        self::assertFalse($this->resolver(\stdClass::class, null, [])->isAvailable('Product'));
    }

    /**
     * @param list<string> $registered
     */
    #[PHPUnit\Test]
    #[PHPUnit\TestWith([[self::CONVENTIONAL], true], 'conventional type registered')]
    #[PHPUnit\TestWith([[DynamicEntityFormType::class], false], 'dynamic type needs an entity class')]
    public function unknownEntityOnlyUsesTheConventionalName(array $registered, bool $available): void
    {
        $resolver = $this->resolver(null, null, $registered);

        self::assertSame(self::CONVENTIONAL, $resolver->resolve('Product'));
        self::assertSame($available, $resolver->isAvailable('Product'));
    }

    #[PHPUnit\Test]
    public function availabilityFallsBackToTheConventionalNameWhenDiscoveryFails(): void
    {
        $discovery = $this->createStub(EntityDiscoveryService::class);
        $discovery->method('resolveEntityClass')->willThrowException(new \RuntimeException('metadata broken'));

        self::assertTrue($this->build($discovery, [self::CONVENTIONAL])->isAvailable('Product'));
    }

    /**
     * @param class-string|null $entityClass
     * @param list<string>      $registered
     */
    private function resolver(?string $entityClass, ?string $formType, array $registered): AdminFormTypeResolver
    {
        $discovery = $this->createStub(EntityDiscoveryService::class);
        $discovery->method('resolveEntityClass')->willReturn($entityClass);
        $discovery->method('getAdminAttribute')->willReturn(new Admin(formType: $formType));

        return $this->build($discovery, $registered);
    }

    /**
     * @param list<string> $registered
     */
    private function build(EntityDiscoveryService $discovery, array $registered): AdminFormTypeResolver
    {
        $registry = $this->createStub(FormRegistryInterface::class);
        $registry->method('hasType')->willReturnCallback(
            static fn (string $type): bool => in_array($type, $registered, true),
        );

        return new AdminFormTypeResolver($discovery, $registry, 'App\\Form\\', 'FormType', 'App\\Entity\\');
    }
}
