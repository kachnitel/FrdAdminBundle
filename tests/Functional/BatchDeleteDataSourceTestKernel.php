<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\BatchDeletableDataSource;
use Kachnitel\AdminBundle\Tests\Fixtures\FlagOnlyDataSource;
use Kachnitel\AdminBundle\Tests\Fixtures\SyncOnlyDataSource;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class BatchDeleteDataSourceTestKernel extends ComponentTestKernel
{
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->register(BatchDeletableDataSource::class)->addTag(DataSourceInterface::class);
        $container->register(FlagOnlyDataSource::class)->addTag(DataSourceInterface::class);
        $container->register(SyncOnlyDataSource::class)->addTag(DataSourceInterface::class);
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache-batch-delete-datasource');
    }
}
