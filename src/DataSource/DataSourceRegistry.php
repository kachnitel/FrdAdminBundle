<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Kachnitel\DataSourceContracts\DataSourceInterface as ContractsDataSourceInterface;
use Kachnitel\DataSourceContracts\DataSourceProviderInterface as ContractsProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Registry for all available data sources.
 *
 * Collects data sources from:
 * 1. Doctrine entities with #[Admin] attribute (via DoctrineDataSourceFactory)
 * 2. Custom DataSourceInterface implementations (auto-discovered)
 * 3. DataSourceProviderInterface implementations (auto-discovered)
 *
 * @internal
 */
class DataSourceRegistry
{
    /** @var array<string, ContractsDataSourceInterface>|null Cached data sources */
    private ?array $dataSources = null;

    /** @var array<string, ContractsDataSourceInterface>|null Entity sources, set only while the others are collected */
    private ?array $collectingEntitySources = null;

    /**
     * @param iterable<ContractsDataSourceInterface> $customDataSources Custom data source implementations
     * @param iterable<ContractsProviderInterface>   $dataSourceProviders Providers of multiple data sources
     * @param DoctrineDataSourceFactory              $doctrineFactory Factory for Doctrine entity data sources
     */
    public function __construct(
        #[AutowireIterator(ContractsDataSourceInterface::class, exclude: [DoctrineDataSource::class])]
        private readonly iterable $customDataSources,
        #[AutowireIterator(ContractsProviderInterface::class)]
        private readonly iterable $dataSourceProviders,
        private readonly DoctrineDataSourceFactory $doctrineFactory,
    ) {}

    /**
     * Get all available data sources.
     *
     * A custom or provided source must not use the identifier of an #[Admin] entity.
     * A custom source replaces a provided one with the same identifier.
     *
     * @return array<string, ContractsDataSourceInterface> Map of identifier => data source
     *
     * @throws \LogicException if a source uses the identifier of an #[Admin] entity,
     *                         or if called while sources are being collected
     */
    public function all(): array
    {
        if ($this->dataSources !== null) {
            return $this->dataSources;
        }

        if ($this->collectingEntitySources !== null) {
            throw new \LogicException(
                'The data source registry was queried while data sources are still being collected. '
                . 'Only #[Admin] entity sources can be looked up from a data source or provider at that point.',
            );
        }

        $entitySources = [];
        foreach ($this->doctrineFactory->createAll() as $dataSource) {
            $entitySources[$dataSource->getIdentifier()] = $dataSource;
        }

        $this->collectingEntitySources = $entitySources;
        try {
            $otherSources = $this->collectOtherSources($entitySources);
        } finally {
            $this->collectingEntitySources = null;
        }

        // Cached only once complete, so a clash is reported on every call.
        return $this->dataSources = $entitySources + $otherSources;
    }

    /**
     * @param array<string, DoctrineDataSource> $entitySources
     *
     * @return array<string, ContractsDataSourceInterface>
     */
    private function collectOtherSources(array $entitySources): array
    {
        $otherSources = [];
        foreach ($this->nonDoctrineSources() as $dataSource) {
            $identifier = $dataSource->getIdentifier();
            if (isset($entitySources[$identifier])) {
                throw new \LogicException(sprintf(
                    'Data source %s uses the identifier "%s", which belongs to the #[Admin] entity %s. Return a different value from getIdentifier().',
                    $dataSource::class,
                    $identifier,
                    $entitySources[$identifier]->getEntityClass(),
                ));
            }

            $otherSources[$identifier] = $dataSource;
        }

        return $otherSources;
    }

    /**
     * Provided sources first, so that custom ones replace them.
     *
     * @return iterable<ContractsDataSourceInterface>
     */
    private function nonDoctrineSources(): iterable
    {
        foreach ($this->dataSourceProviders as $provider) {
            yield from $provider->getDataSources();
        }

        yield from $this->customDataSources;
    }

    /**
     * Get a data source by identifier.
     */
    public function get(string $identifier): ?ContractsDataSourceInterface
    {
        // Permission checks made during collection look up entity sources by identifier.
        return $this->collectingEntitySources[$identifier] ?? $this->all()[$identifier] ?? null;
    }

    /**
     * Check if a data source exists.
     */
    public function has(string $identifier): bool
    {
        return isset($this->all()[$identifier]);
    }

    /**
     * Get all data source identifiers.
     *
     * @return array<string>
     */
    public function getIdentifiers(): array
    {
        return array_keys($this->all());
    }

    /**
     * Resolve a data source using a fallback chain:
     * 1. dataSourceId (explicit registry lookup)
     * 2. entityShortClass (registry lookup, Doctrine sources only)
     * 3. entityClass (on-demand DoctrineDataSource creation)
     *
     * @throws \RuntimeException if no data source can be resolved
     * @throws \LogicException if a lookup by entity short class finds a non-Doctrine source
     */
    public function resolve(?string $dataSourceId, string $entityShortClass, string $entityClass): ContractsDataSourceInterface
    {
        // 1. Explicit data source ID
        if ($dataSourceId !== null) {
            $dataSource = $this->get($dataSourceId);
            if ($dataSource !== null) {
                return $dataSource;
            }
            throw new \RuntimeException(sprintf('Data source "%s" not found.', $dataSourceId));
        }

        // 2. Entity short class from registry
        if ($entityShortClass !== '') {
            $dataSource = $this->get($entityShortClass);
            if ($dataSource instanceof DoctrineDataSource) {
                return $dataSource;
            }
            // Lists addressed by entity class treat rows as Doctrine entities.
            if ($dataSource !== null) {
                throw new \LogicException(sprintf(
                    'Data source %s is not a Doctrine source, so it cannot be listed by entity class. Use dataSourceId="%s" instead.',
                    $dataSource::class,
                    $entityShortClass,
                ));
            }
        }

        // 3. On-demand Doctrine data source
        if ($entityClass !== '') {
            /** @var class-string $entityClass */
            return $this->doctrineFactory->createForClass($entityClass);
        }

        throw new \RuntimeException('No data source or entity class configured.');
    }

    /**
     * Clear the cached data sources.
     *
     * Useful for testing or when data sources change dynamically.
     */
    public function clearCache(): void
    {
        $this->dataSources = null;
        $this->doctrineFactory->clearCache();
    }
}
