<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\Utils\Text;
use Kachnitel\DataSourceContracts\ColumnMetadata;

/**
 * Reads #[AdminCustomColumn] attributes from an entity class and converts them
 * to ColumnMetadata objects ready for use in DoctrineDataSource::getColumns().
 */
class DoctrineCustomColumnProvider
{
    /**
     * Return ColumnMetadata for every #[AdminCustomColumn] attribute on the class,
     * keyed by column name.
     *
     * @param class-string $entityClass
     * @return array<string, ColumnMetadata>
     */
    public function getCustomColumns(string $entityClass): array
    {
        $reflection = new \ReflectionClass($entityClass);
        $attributes = $reflection->getAttributes(AdminCustomColumn::class);

        if ($attributes === []) {
            return [];
        }

        $columns = [];
        foreach ($attributes as $attribute) {
            /** @var AdminCustomColumn $customColumn */
            $customColumn = $attribute->newInstance();

            $columns[$customColumn->name] = new ColumnMetadata(
                name: $customColumn->name,
                label: $customColumn->label ?? Text::humanize(str_replace('.', '_', $customColumn->name)),
                type: 'custom',
                sortable: $customColumn->sortField !== null,
                template: $customColumn->template,
            );
        }

        return $columns;
    }

    /**
     * sortField of every custom column that declares one, keyed by column name.
     *
     * @param class-string $entityClass
     * @return array<string, string>
     */
    public function getSortFields(string $entityClass): array
    {
        $sortFields = [];
        foreach ((new \ReflectionClass($entityClass))->getAttributes(AdminCustomColumn::class) as $attribute) {
            $column = $attribute->newInstance();
            if ($column->sortField !== null) {
                $sortFields[$column->name] = $column->sortField;
            }
        }

        return $sortFields;
    }
}
