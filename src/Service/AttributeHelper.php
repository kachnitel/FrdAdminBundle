<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminColumn;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Attribute\ColumnPermission;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use ReflectionAttribute;
use ReflectionClass;

/**
 * Static helper for working with PHP attributes on entities.
 *
 * @internal
 */
final class AttributeHelper
{
    /**
     * Get an attribute from an entity class.
     *
     * @template T of object
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    public static function getAttribute(object|string $entity, string $attributeClass): mixed
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return null;
        }

        $attribute = (new ReflectionClass($realClass))->getAttributes($attributeClass)[0] ?? null;

        return $attribute?->newInstance();
    }

    /**
     * Get all instances of an attribute from an entity class.
     *
     * @template T of object
     * @param class-string<T> $attributeClass
     * @return list<T>
     */
    public static function getAttributes(object|string $entity, string $attributeClass): array
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return [];
        }

        $attributes = (new ReflectionClass($realClass))->getAttributes($attributeClass);

        $instances = [];
        foreach ($attributes as $attribute) {
            $instances[] = $attribute->newInstance();
        }

        return $instances;
    }

    /**
     * @param class-string $attributeClass
     */
    public static function hasAttribute(object|string $entity, string $attributeClass): bool
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return false;
        }

        return (new ReflectionClass($realClass))->getAttributes($attributeClass) !== [];
    }

    /**
     * Get the arguments passed to each class attribute without instantiating it.
     *
     * @param class-string $attributeClass
     * @return list<array<array-key, mixed>>
     */
    public static function getAttributeArguments(object|string $entity, string $attributeClass): array
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return [];
        }

        return array_map(
            static fn (ReflectionAttribute $attribute): array => $attribute->getArguments(),
            (new ReflectionClass($realClass))->getAttributes($attributeClass),
        );
    }

    /**
     * Get an attribute from a property.
     *
     * @template T of object
     * @param object|class-string $entity
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    public static function getPropertyAttribute(object|string $entity, string $property, string $attributeClass): mixed
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return null;
        }

        $reflectionProperty = PropertyReflection::get(new ReflectionClass($realClass), $property);
        $attribute = $reflectionProperty->getAttributes($attributeClass)[0] ?? null;

        return $attribute?->newInstance();
    }

    /**
     * Get all instances of an attribute from a property.
     *
     * @template T of object
     * @param object|class-string $entity
     * @param class-string<T> $attributeClass
     * @return list<T>
     */
    public static function getPropertyAttributes(object|string $entity, string $property, string $attributeClass): array
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return [];
        }

        $reflectionClass = new ReflectionClass($realClass);
        $reflectionProperty = PropertyReflection::get($reflectionClass, $property);
        $attributes = $reflectionProperty->getAttributes($attributeClass);

        $instances = [];
        foreach ($attributes as $attribute) {
            $instances[] = $attribute->newInstance();
        }

        return $instances;
    }

    /**
     * @param class-string $attributeClass
     */
    public static function hasPropertyAttribute(object|string $entity, string $property, string $attributeClass): bool
    {
        $realClass = self::resolveRealClass($entity);
        if ($realClass === null) {
            return false;
        }

        return PropertyReflection::get(new ReflectionClass($realClass), $property)
            ->getAttributes($attributeClass) !== [];
    }

    /**
     * @return Admin|null
     */
    public static function getAdminAttribute(object|string $entity): ?Admin
    {
        return self::getAttribute($entity, Admin::class);
    }

    /**
     * @param object|class-string $entity
     * @return AdminColumn|null
     */
    public static function getAdminColumnAttribute(object|string $entity, string $property): ?AdminColumn
    {
        return self::getPropertyAttribute($entity, $property, AdminColumn::class);
    }

    /**
     * @param object|class-string $entity
     * @return ColumnFilter|null
     */
    public static function getColumnFilterAttribute(object|string $entity, string $property): ?ColumnFilter
    {
        return self::getPropertyAttribute($entity, $property, ColumnFilter::class);
    }

    /**
     * @param object|class-string $entity
     */
    public static function hasColumnFilterAttribute(object|string $entity, string $property): bool
    {
        return self::hasPropertyAttribute($entity, $property, ColumnFilter::class);
    }

    /**
     * @param object|class-string $entity
     * @return ColumnPermission|null
     */
    public static function getColumnPermissionAttribute(object|string $entity, string $property): ?ColumnPermission
    {
        return self::getPropertyAttribute($entity, $property, ColumnPermission::class);
    }

    /**
     * Real class name (Doctrine proxies unwrapped) of an object or class-string,
     * or null when a string does not name an existing class.
     *
     * @return class-string|null
     */
    private static function resolveRealClass(object|string $entity): ?string
    {
        if (!is_object($entity) && !class_exists($entity)) {
            return null;
        }

        return ObjectHelper::getRealClass(is_object($entity) ? get_class($entity) : $entity);
    }
}
