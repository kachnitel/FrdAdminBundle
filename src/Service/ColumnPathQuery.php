<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;

/**
 * The list query's knowledge of dotted column paths: joins, filter targets and search fields.
 */
class ColumnPathQuery
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListQueryColumnGuard $columnGuard,
        private readonly ColumnPathResolver $resolver,
    ) {}

    /**
     * DQL expression for a field or to-one path, adding the LEFT JOINs it needs.
     * Aliases follow the relation filter's "rel_a_b" convention so joins are shared.
     *
     * @param class-string $entityClass
     */
    public function field(QueryBuilder $qb, string $entityClass, string $path): string
    {
        if (!str_contains($path, '.') || !$this->resolver->isPath($entityClass, $path)) {
            return 'e.' . $path;
        }

        $resolved = $this->resolver->resolve($entityClass, $path);
        $parent = 'e';
        $alias = 'rel';

        foreach ($resolved->associations as $hop) {
            $alias .= '_' . $hop['property'];
            $this->leftJoinOnce($qb, $parent . '.' . $hop['property'], $alias);
            $parent = $alias;
        }

        return $parent . '.' . $resolved->leaf;
    }

    public function leftJoinOnce(QueryBuilder $qb, string $join, string $alias): void
    {
        /** @var array<string, array<Join>>|null $joinParts */
        $joinParts = $qb->getDQLPart('join');

        foreach ($joinParts ?? [] as $joins) {
            foreach ($joins as $existing) {
                if ($existing->getAlias() === $alias) {
                    return;
                }
            }
        }

        $qb->leftJoin($join, $alias);
    }

    /**
     * Completes a column's filter metadata with what it compares against: `path`,
     * `dqlField` and `relationAlias`. Returns null when the user may not filter on it.
     *
     * @param class-string $entityClass
     * @param array<string, mixed> $metadata
     * @param list<string> $denied
     * @return array<string, mixed>|null
     */
    public function filterTarget(
        QueryBuilder $qb,
        string $entityClass,
        string $column,
        array $metadata,
        array $denied,
    ): ?array {
        $path = is_string($metadata['path'] ?? null) ? $metadata['path'] : $column;

        if ($this->columnGuard->isDenied($entityClass, $column, $denied)
            || $this->columnGuard->isDenied($entityClass, $path, $denied)) {
            return null;
        }

        return [
            'path' => $path,
            'dqlField' => $this->field($qb, $entityClass, $path),
            'relationAlias' => 'rel_' . str_replace('.', '_', $path),
        ] + $metadata;
    }

    /**
     * Text columns reached through a relation that the list shows.
     *
     * @param class-string $entityClass
     * @param list<string> $denied
     * @return list<string>
     */
    public function searchablePaths(string $entityClass, array $denied): array
    {
        $paths = [];

        foreach ($this->resolver->configuredPaths($entityClass) as $column => $path) {
            $resolved = $this->resolver->resolve($entityClass, $path);
            if ($resolved->leafIsAssociation
                || $this->columnGuard->isDenied($entityClass, $column, $denied)
                || $this->columnGuard->isDenied($entityClass, $path, $denied)) {
                continue;
            }

            $type = $this->em->getClassMetadata($resolved->leafClass)->getTypeOfField($resolved->leaf);
            if (in_array($type, ['string', 'text'], true)) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Whether the field at $path (dot-notation allowed, relative to $class) is a field
     * that is not of one of $textTypes.
     *
     * @param class-string $class
     * @param list<string> $textTypes
     */
    public function isNonTextField(string $class, string $path, array $textTypes): bool
    {
        $meta = $this->em->getClassMetadata($class);
        $parts = explode('.', $path);
        $leaf = array_pop($parts);

        foreach ($parts as $segment) {
            if (!$meta->hasAssociation($segment)) {
                return false;
            }
            $meta = $this->em->getClassMetadata($meta->getAssociationTargetClass($segment));
        }

        return $meta->hasField($leaf) && !in_array($meta->getTypeOfField($leaf), $textTypes, true);
    }
}
