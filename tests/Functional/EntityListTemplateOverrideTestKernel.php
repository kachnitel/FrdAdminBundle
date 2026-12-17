<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class EntityListTemplateOverrideTestKernel extends ComponentTestKernel
{
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->loadFromExtension('twig', [
            'paths' => [
                '%kernel.project_dir%/tests/templates/entity-list-override' => 'KachnitelAdmin',
            ],
        ]);
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache-entity-list-override');
    }
}
