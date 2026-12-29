<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\ColumnPath;

/**
 * A validated path from a root entity through to-one associations to a leaf property.
 *
 * @internal
 */
final readonly class ColumnPath
{
    /**
     * @param list<array{class: class-string, property: string}> $associations Hops before the leaf
     * @param class-string $leafClass Class that owns the leaf property
     */
    public function __construct(
        public string $path,
        public array $associations,
        public string $leafClass,
        public string $leaf,
        public bool $leafIsAssociation,
    ) {}
}
