<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\FilterMetadataProvider;
use Kachnitel\AdminBundle\Utils\Text;
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\FilterMetadata;

/**
 * Columns, values and filters that reach outside the listed entity's own properties:
 * related columns ("order.status") and custom columns with a sortField.
 *
 * @internal
 */
class DoctrineRelatedColumnProvider
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ColumnPathResolver $resolver,
        private readonly DoctrineCustomColumnProvider $customColumnProvider,
        private readonly DoctrineColumnTypeMapper $columnTypeMapper,
        private readonly FilterMetadataProvider $filterMetadataProvider,
        private readonly DoctrineFilterConverter $filterConverter,
        private readonly DoctrineItemValueResolver $itemValueResolver,
    ) {}

    /**
     * @param class-string $entityClass
     */
    public function isPath(string $entityClass, string $name): bool
    {
        return $this->resolver->isPath($entityClass, $name);
    }

    /**
     * @param class-string $entityClass
     */
    public function getColumn(string $entityClass, string $name): ColumnMetadata
    {
        $path = $this->resolver->resolve($entityClass, $name);

        return new ColumnMetadata(
            name: $name,
            label: $this->label($name),
            type: $this->columnTypeMapper->getColumnType($this->em->getClassMetadata($path->leafClass), $path->leaf),
            sortable: !$path->leafIsAssociation,
        );
    }

    /**
     * Fails early on a bad sortField. A relation can be filtered on but not sorted by.
     *
     * @param class-string $entityClass
     */
    public function checkSortField(string $entityClass, ColumnMetadata $column, string $sortField): ColumnMetadata
    {
        if (!$this->resolver->resolve($entityClass, $sortField)->leafIsAssociation) {
            return $column;
        }

        return new ColumnMetadata(
            name: $column->name,
            label: $column->label,
            type: $column->type,
            sortable: false,
            template: $column->template,
        );
    }

    /**
     * @param class-string $entityClass
     */
    public function getValue(object $item, string $entityClass, string $name): mixed
    {
        $path = $this->resolver->resolve($entityClass, $name);

        foreach ($path->associations as $hop) {
            $item = $this->itemValueResolver->resolve($item, $hop['property'], $this->em->getClassMetadata($hop['class']));
            if (!is_object($item)) {
                return null;
            }
            // Metadata reads raw property values, which are empty on an unloaded proxy
            $this->em->initializeObject($item);
        }

        return $this->itemValueResolver->resolve($item, $path->leaf, $this->em->getClassMetadata($path->leafClass));
    }

    /**
     * Filters of related columns (from the target property) and of custom columns
     * (through their sortField).
     *
     * @param class-string $entityClass
     * @param array<string>|null $columns           Admin::columns
     * @param array<string>|null $filterableColumns Admin::filterableColumns
     * @return array<string, FilterMetadata>
     */
    public function getFilters(string $entityClass, ?array $columns, ?array $filterableColumns): array
    {
        $custom = $this->customColumnProvider->getCustomColumns($entityClass);
        $sortFields = $this->customColumnProvider->getSortFields($entityClass);
        $filters = [];

        foreach ($columns ?? array_keys($custom) as $name) {
            $target = isset($custom[$name]) ? ($sortFields[$name] ?? null) : $this->pathOrNull($entityClass, $name);

            if ($target === null || ($filterableColumns !== null && !in_array($name, $filterableColumns, true))) {
                continue;
            }

            $label = isset($custom[$name]) ? $custom[$name]->label : $this->label($name);
            $filter = $this->buildFilter($this->resolver->resolve($entityClass, $target), $name, $label);
            if ($filter !== null) {
                $filters[$name] = $filter;
            }
        }

        return $filters;
    }

    /**
     * @param class-string $entityClass
     */
    private function pathOrNull(string $entityClass, string $name): ?string
    {
        return $this->resolver->isPath($entityClass, $name) ? $name : null;
    }

    private function buildFilter(ColumnPath $path, string $name, string $label): ?FilterMetadata
    {
        if ($this->em->getClassMetadata($path->leafClass)->isCollectionValuedAssociation($path->leaf)) {
            return null;
        }

        /** @var array{type?: string, enabled?: bool, priority?: int}|null $config */
        $config = $this->filterMetadataProvider->getFilterForProperty($path->leafClass, $path->leaf);
        if ($config === null || !($config['enabled'] ?? true)) {
            return null;
        }

        return $this->filterConverter->convert($name, ['label' => $label] + $config);
    }

    private function label(string $name): string
    {
        return Text::humanize(str_replace('.', '_', $name));
    }
}
