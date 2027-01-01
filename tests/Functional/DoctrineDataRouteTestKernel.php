<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\ObjectAuthVoter;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** Real AdminEntityVoter with HTTP Basic, plus the object-subject voter. */
class DoctrineDataRouteTestKernel extends DashboardPermissionTestKernel
{
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->register(ObjectAuthVoter::class)->addTag('security.voter');
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache-doctrine-data-route');
    }
}
