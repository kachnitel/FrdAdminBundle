<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\ColumnPath\InvalidColumnPathException;

/**
 * Turns dotted column names into validated ColumnPath objects.
 *
 * Only to-one associations may be traversed, and never into an entity using
 * object-level authorization: its rows cannot be restricted from here.
 */
class ColumnPathResolver
{
    /** @var array<class-string, array{0: ?Admin, 1: array<string, ?string>}> */
    private array $columnConfigs = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Whether $name points through an association. Embedded fields ("address.city")
     * are ordinary Doctrine fields and do not count.
     *
     * @param class-string $class
     */
    public function isPath(string $class, string $name): bool
    {
        return str_contains($name, '.') && !$this->em->getClassMetadata($class)->hasField($name);
    }

    /**
     * @param class-string $class
     * @throws InvalidColumnPathException
     */
    public function resolve(string $class, string $path): ColumnPath
    {
        $segments = explode('.', $path);
        $associations = [];
        $current = $class;

        while (true) {
            $metadata = $this->em->getClassMetadata($current);
            $rest = implode('.', $segments);

            if ($metadata->hasField($rest)) {
                return new ColumnPath($path, $associations, $current, $rest, false);
            }

            $segment = (string) array_shift($segments);

            if (!$metadata->hasAssociation($segment)) {
                throw $this->invalid($class, $path, sprintf('"%s" has no field or association "%s"', $current, $segment));
            }

            if ($metadata->isCollectionValuedAssociation($segment)) {
                throw $this->invalid($class, $path, sprintf('"%s" is a to-many association', $segment));
            }

            /** @var class-string $target */
            $target = $metadata->getAssociationTargetClass($segment);

            if ($this->usesObjectAuth($target)) {
                throw $this->invalid($class, $path, sprintf('"%s" uses object-level authorization', $target));
            }

            if ($segments === []) {
                return new ColumnPath($path, $associations, $current, $segment, true);
            }

            $associations[] = ['class' => $current, 'property' => $segment];
            $current = $target;
        }
    }

    /**
     * Whether the list of $class shows $field, directly or as a custom column's sortField.
     *
     * @param class-string $class
     */
    public function isListed(string $class, string $field): bool
    {
        if (!class_exists($class)) {
            return true;
        }

        [$admin, $sortFields] = $this->columnConfig($class);

        $columns = $admin?->getColumns();

        foreach ($columns ?? array_keys($sortFields) as $name) {
            if ($name === $field || ($sortFields[$name] ?? null) === $field) {
                return true;
            }
        }

        return $columns === null && !in_array($field, $admin?->getExcludeColumns() ?? [], true);
    }

    /**
     * Association paths the list of $class is configured to show, keyed by column name.
     * A custom column contributes its sortField; other dotted columns contribute themselves.
     *
     * @param class-string $class
     * @return array<string, string>
     */
    public function configuredPaths(string $class): array
    {
        if (!class_exists($class)) {
            return [];
        }

        [$admin, $sortFields] = $this->columnConfig($class);

        $paths = [];
        foreach ($admin?->getColumns() ?? array_keys($sortFields) as $name) {
            $path = array_key_exists($name, $sortFields) ? $sortFields[$name] : $name;

            if ($path !== null && $this->isPath($class, $path)) {
                $paths[$name] = $path;
            }
        }

        return $paths;
    }

    /**
     * @param class-string $class
     * @return array{0: ?Admin, 1: array<string, ?string>} The Admin attribute, and custom columns' sortFields
     */
    private function columnConfig(string $class): array
    {
        // Asked once per field while building the search scope, and attributes never change
        return $this->columnConfigs[$class] ??= $this->readColumnConfig($class);
    }

    /**
     * @param class-string $class
     * @return array{0: ?Admin, 1: array<string, ?string>}
     */
    private function readColumnConfig(string $class): array
    {
        $reflection = new \ReflectionClass($class);
        $sortFields = [];

        foreach ($reflection->getAttributes(AdminCustomColumn::class) as $attribute) {
            $column = $attribute->newInstance();
            $sortFields[$column->name] = $column->sortField;
        }

        return [($reflection->getAttributes(Admin::class)[0] ?? null)?->newInstance(), $sortFields];
    }

    /**
     * @param class-string $class
     */
    private function usesObjectAuth(string $class): bool
    {
        if (!class_exists($class)) {
            return false;
        }

        $attribute = (new \ReflectionClass($class))->getAttributes(Admin::class)[0] ?? null;

        return $attribute?->newInstance()->isEnableObjectAuth() ?? false;
    }

    private function invalid(string $class, string $path, string $reason): InvalidColumnPathException
    {
        return new InvalidColumnPathException(sprintf('Invalid column path "%s" on "%s": %s.', $path, $class, $reason));
    }
}
