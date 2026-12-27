<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\ColumnPath\InvalidColumnPathException;
use Kachnitel\AdminBundle\Service\Traits\AssociationFilterConfigTrait;

/**
 * The list query's knowledge of dotted column paths: joins, filter targets and search fields.
 */
class ColumnPathQuery
{
    use AssociationFilterConfigTrait;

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
     * Loads every relation the list's columns read for a page of entities in one extra
     * query. Kept separate from the list query so a custom repositoryMethod is unaffected.
     *
     * @param class-string $entityClass
     * @param array<object> $entities
     */
    public function preload(string $entityClass, array $entities): void
    {
        $joins = $this->relationJoins($entityClass);
        if ($joins === [] || $entities === []) {
            return;
        }

        $metadata = $this->em->getClassMetadata($entityClass);
        if (count($metadata->getIdentifierFieldNames()) !== 1) {
            return; // composite identifiers stay lazy-loaded
        }

        $idField = $metadata->getSingleIdentifierFieldName();
        $qb = $this->em->createQueryBuilder()->select('e')->from($entityClass, 'e');

        foreach ($joins as $alias => $join) {
            $qb->leftJoin($join, $alias)->addSelect($alias);
        }

        foreach (array_values($entities) as $i => $entity) {
            $qb->orWhere(sprintf('e.%s = :id%d', $idField, $i))
                ->setParameter('id' . $i, $metadata->getFieldValue($entity, $idField), $metadata->getTypeOfField($idField));
        }

        $qb->getQuery()->getResult();
    }

    /**
     * @param class-string $entityClass
     * @return array<string, string> Join expression keyed by alias, parents first
     */
    private function relationJoins(string $entityClass): array
    {
        $joins = [];

        foreach ($this->resolver->configuredPaths($entityClass) as $path) {
            $resolved = $this->resolver->resolve($entityClass, $path);
            $relations = array_column($resolved->associations, 'property');
            if ($resolved->leafIsAssociation) {
                $relations[] = $resolved->leaf; // its label is rendered too
            }

            $parent = 'e';
            $alias = 'rel';
            foreach ($relations as $relation) {
                $alias .= '_' . $relation;
                $joins[$alias] = $parent . '.' . $relation;
                $parent = $alias;
            }
        }

        return $joins;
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
     * @param class-string $class
     */
    public function isListed(string $class, string $field): bool
    {
        return $this->resolver->isListed($class, $field);
    }

    /**
     * Text fields behind the listed to-one relation cells: the column filter's search
     * fields, without its fallback to the identifier.
     *
     * @param class-string $entityClass
     * @param list<string> $denied
     * @return list<string>
     */
    public function relationSearchPaths(string $entityClass, array $denied): array
    {
        $metadata = $this->em->getClassMetadata($entityClass);
        $paths = [];

        foreach ($metadata->getAssociationNames() as $association) {
            if (!$metadata->isSingleValuedAssociation($association) || !$this->isListed($entityClass, $association)) {
                continue;
            }

            $target = $this->resolveAssociationTarget($metadata, $association);
            $attribute = $this->columnFilterAttribute($entityClass, $association);

            foreach ($this->resolveSearchFields($target['metadata'], $target['entityName'], $attribute) as $field) {
                $path = $association . '.' . $field;

                if (!$this->columnGuard->isDenied($entityClass, $path, $denied) && $this->isTextPath($entityClass, $path)) {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }

    /**
     * Text fields of listed collections that opted in with `excludeFromGlobalSearch: false`.
     *
     * @param class-string $entityClass
     * @param list<string> $denied
     * @return list<string>
     */
    public function collectionSearchPaths(string $entityClass, array $denied): array
    {
        $metadata = $this->em->getClassMetadata($entityClass);
        $paths = [];

        foreach ($metadata->getAssociationNames() as $association) {
            if (!$metadata->isCollectionValuedAssociation($association)) {
                continue;
            }

            $attribute = $this->columnFilterAttribute($entityClass, $association);

            if ($attribute?->excludeFromGlobalSearch !== false || !$this->isListed($entityClass, $association)) {
                continue;
            }

            $target = $this->resolveAssociationTarget($metadata, $association);

            if ($this->resolver->usesObjectAuth($target['class'])) {
                continue;
            }

            foreach ($this->resolveSearchFields($target['metadata'], $target['entityName'], $attribute) as $field) {
                if (!$this->columnGuard->isDenied($entityClass, $association . '.' . $field, $denied)
                    && $this->isTextPath($target['class'], $field)) {
                    $paths[] = $association . '.' . $field;
                }
            }
        }

        return $paths;
    }

    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    /**
     * False also for paths that may not be traversed, such as into object-authorized entities.
     *
     * @param class-string $entityClass
     */
    private function isTextPath(string $entityClass, string $path): bool
    {
        try {
            $resolved = $this->resolver->resolve($entityClass, $path);
        } catch (InvalidColumnPathException) {
            return false;
        }

        $type = $this->em->getClassMetadata($resolved->leafClass)->getTypeOfField($resolved->leaf);

        return !$resolved->leafIsAssociation && in_array($type, ['string', 'text'], true);
    }

    /**
     * @param class-string $class
     */
    private function columnFilterAttribute(string $class, string $property): ?ColumnFilter
    {
        $reflection = new \ReflectionClass($class);

        // Private properties are only visible on the class that declares them
        while ($reflection !== false && !$reflection->hasProperty($property)) {
            $reflection = $reflection->getParentClass();
        }

        if ($reflection === false) {
            return null;
        }

        return ($reflection->getProperty($property)->getAttributes(ColumnFilter::class)[0] ?? null)?->newInstance();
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
