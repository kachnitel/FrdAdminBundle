<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit;

use Kachnitel\AdminBundle\KachnitelAdminBundle;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;

#[PHPUnit\CoversClass(KachnitelAdminBundle::class)]
#[PHPUnit\Group('bundle-config')]
final class KachnitelAdminBundleConfigurationTest extends TestCase
{
    #[PHPUnit\Test]
    #[PHPUnit\TestWith(['route_prefix', 'app_admin_entity'])]
    #[PHPUnit\TestWith(['enable_generic_controller', false])]
    public function rejectsRemovedOption(string $option, string|bool $value): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageIsOrContains($option);

        (new Processor())->processConfiguration($this->configuration(), [[$option => $value]]);
    }

    private function configuration(): ConfigurationInterface
    {
        $extension = (new KachnitelAdminBundle())->getContainerExtension();
        self::assertInstanceOf(ConfigurationExtensionInterface::class, $extension);

        $configuration = $extension->getConfiguration([], new ContainerBuilder());
        self::assertNotNull($configuration);

        return $configuration;
    }
}
