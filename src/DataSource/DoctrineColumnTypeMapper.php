<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Doctrine\ORM\Mapping as ORM;

/**
 * Maps Doctrine field/association types to admin column type strings.
 *
 * @see DoctrineDataSource
 *
 * @internal
 */
class DoctrineColumnTypeMapper
{
    /**
     * Resolve the admin column type for a given Doctrine field or association.
     *
     * Returns one of: integer, decimal, boolean, date, datetime, time, text,
     * json, array, string, collection, relation.
     *
     * @param ORM\ClassMetadata<object> $metadata
     */
    public function getColumnType(ORM\ClassMetadata $metadata, string $column): string
    {
        if ($metadata->hasField($column)) {
            return $this->mapFieldType($metadata->getTypeOfField($column) ?? 'string');
        }

        if ($metadata->hasAssociation($column)) {
            return $metadata->isCollectionValuedAssociation($column) ? 'collection' : 'relation';
        }

        return 'string';
    }

    /**
     * Map a raw Doctrine field type string to an admin column type string.
     */
    private function mapFieldType(string $type): string
    {
        return match ($type) {
            'integer', 'smallint', 'bigint'                                    => 'integer',
            'decimal', 'float'                                                 => 'decimal',
            'boolean'                                                          => 'boolean',
            'date', 'date_immutable'                                           => 'date',
            'datetime', 'datetime_immutable', 'datetimetz', 'datetimetz_immutable' => 'datetime',
            'time', 'time_immutable'                                           => 'time',
            'text'                                                             => 'text',
            'json', 'json_array'                                               => 'json',
            'array', 'simple_array'                                            => 'array',
            default                                                            => 'string',
        };
    }
}
