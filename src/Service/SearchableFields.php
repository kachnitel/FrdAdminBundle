<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\ColumnPath\InvalidColumnPathException;
use Kachnitel\AdminBundle\Service\Traits\AssociationFilterConfigTrait;

/**
 * What global search covers: only what the list shows and the user may see.
 */
class SearchableFields
{
    use AssociationFilterConfigTrait;

    private const TEXT_TYPES = ['string', 'text'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListQueryColumnGuard $columnGuard,
        private readonly ColumnPathResolver $resolver,
    ) {}

    /**
     * @param class-string $entityClass
     * @return array{0: list<string>, 1: array<string, list<string>>} Field paths, and item fields keyed by collection
     */
    public function forClass(string $entityClass): array
    {
        $metadata = $this->em->getClassMetadata($entityClass);
        $denied = $this->columnGuard->deniedColumns($entityClass);
        $paths = array_values(array_filter(
            $metadata->getFieldNames(),
            fn (string $field): bool => in_array($metadata->getTypeOfField($field), self::TEXT_TYPES, true)
                && !in_array($field, $denied, true)
                && $this->resolver->isListed($entityClass, $field),
        ));
        $collections = [];

        foreach ($metadata->getAssociationNames() as $association) {
            $isCollection = $metadata->isCollectionValuedAssociation($association);
            $fields = $this->associationFields($entityClass, $association, $isCollection, $denied);

            if (!$isCollection) {
                array_push($paths, ...array_map(fn (string $field): string => $association . '.' . $field, $fields));
            } elseif ($fields !== []) {
                $collections[$association] = $fields;
            }
        }

        return [array_values(array_unique([...$paths, ...$this->columnPaths($entityClass, $denied)])), $collections];
    }

    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    /**
     * The search fields of a relation or collection, the same ones its column filter uses.
     * Collections are searched only when they opt in.
     *
     * @param class-string $entityClass
     * @param list<string> $denied
     * @return list<string>
     */
    private function associationFields(string $entityClass, string $association, bool $isCollection, array $denied): array
    {
        $attribute = $this->columnFilterAttribute($entityClass, $association);

        if (($isCollection && $attribute?->excludeFromGlobalSearch !== false)
            || !$this->resolver->isListed($entityClass, $association)) {
            return [];
        }

        $target = $this->resolveAssociationTarget($this->em->getClassMetadata($entityClass), $association);
        $fields = $this->resolveSearchFields($target['metadata'], $target['entityName'], $attribute);

        // Explicit searchFields are searched exactly as the column filter searches them.
        // Defaults stay out of object-authorized entities and skip the bare identifier.
        $explicit = ($attribute?->searchFields ?? []) !== [];

        if (!$explicit && ($fields === ['id'] || $this->resolver->usesObjectAuth($target['class']))) {
            return [];
        }

        return array_values(array_filter(
            $fields,
            fn (string $field): bool => !$this->columnGuard->isDenied($entityClass, $association . '.' . $field, $denied)
                && ($explicit || $this->isTraversable($target['class'], $field)),
        ));
    }

    /**
     * Text fields behind the dotted columns the list is configured to show.
     *
     * @param class-string $entityClass
     * @param list<string> $denied
     * @return list<string>
     */
    private function columnPaths(string $entityClass, array $denied): array
    {
        $paths = [];

        foreach ($this->resolver->configuredPaths($entityClass) as $column => $path) {
            $resolved = $this->resolver->resolve($entityClass, $path);
            if ($resolved->leafIsAssociation
                || $this->columnGuard->isDenied($entityClass, $column, $denied)
                || $this->columnGuard->isDenied($entityClass, $path, $denied)) {
                continue;
            }

            if (in_array($this->em->getClassMetadata($resolved->leafClass)->getTypeOfField($resolved->leaf), self::TEXT_TYPES, true)) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * False for paths that may not be followed, such as into object-authorized entities.
     *
     * @param class-string $class
     */
    private function isTraversable(string $class, string $path): bool
    {
        try {
            $this->resolver->resolve($class, $path);
        } catch (InvalidColumnPathException) {
            return false;
        }

        return true;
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
}
