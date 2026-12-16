<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** Kernel with framework.translator disabled, to verify the bundle works without a translator. */
class NoTranslatorTestKernel extends TestKernel
{
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('framework', ['translator' => false]);
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache-no-translator');
    }
}
