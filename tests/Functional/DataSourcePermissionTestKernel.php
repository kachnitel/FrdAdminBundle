<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\RestrictedDataSource;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class DataSourcePermissionTestKernel extends DashboardPermissionTestKernel
{
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->register(RestrictedDataSource::class)->addTag(DataSourceInterface::class);
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache-datasource-perm');
    }
}
