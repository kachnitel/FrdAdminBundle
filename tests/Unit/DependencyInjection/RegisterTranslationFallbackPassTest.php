<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DependencyInjection;

use Kachnitel\AdminBundle\DependencyInjection\Compiler\RegisterTranslationFallbackPass;
use Kachnitel\AdminBundle\Translation\Fallback\FallbackTranslationExtension;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** Specification for the conditional fallback registration; fails until implemented. */
#[PHPUnit\Group('translations-fallback')]
final class RegisterTranslationFallbackPassTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(RegisterTranslationFallbackPass::class)) {
            $this->markTestSkipped('Fallback not implemented (only needed if the no-translator spike fails).');
        }
    }

    #[PHPUnit\Test]
    public function registersFallbackWhenNoTranslationExtensionExists(): void
    {
        $container = new ContainerBuilder();
        (new RegisterTranslationFallbackPass())->process($container);

        $this->assertTrue($container->hasDefinition(FallbackTranslationExtension::class));
        $this->assertTrue($container->getDefinition(FallbackTranslationExtension::class)->hasTag('twig.extension'));
    }

    #[PHPUnit\Test]
    public function skipsFallbackWhenSymfonyTranslationExtensionExists(): void
    {
        $container = new ContainerBuilder();
        $container->register('twig.extension.trans');
        (new RegisterTranslationFallbackPass())->process($container);

        $this->assertFalse($container->hasDefinition(FallbackTranslationExtension::class));
    }
}
