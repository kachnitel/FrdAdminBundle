<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;

/**
 * Helper service for working with PHP attributes on entities.
 */
class AttributeHelper
{
    /**
     * Get an attribute from an entity class.
     *
     * @template T
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    public function getAttribute(object|string $entity, string $attributeClass): mixed
    {
        $realClass = $this->resolveRealClass($entity);
        if ($realClass === null) {
            return null;
        }

        $reflectionClass = new \ReflectionClass($realClass);
        $reflectionAttr = $reflectionClass->getAttributes($attributeClass)[0] ?? null;

        return $reflectionAttr ? $reflectionAttr->newInstance() : null;
    }

    /**
     * Get an attribute from a property.
     *
     * @template T of object
     * @param object|class-string $entity
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    public function getPropertyAttribute(object|string $entity, string $property, string $attributeClass): mixed
    {
        $realClass = $this->resolveRealClass($entity);
        if ($realClass === null) {
            return null;
        }

        $reflectionClass = new \ReflectionClass($realClass);
        $reflectionProperty = PropertyReflection::get($reflectionClass, $property);
        $reflectionAttr = $reflectionProperty->getAttributes($attributeClass)[0] ?? null;

        return $reflectionAttr ? $reflectionAttr->newInstance() : null;
    }

    /**
     * Real class name (Doctrine proxies unwrapped) of an object or class-string,
     * or null when a string does not name an existing class.
     *
     * @return class-string|null
     */
    private function resolveRealClass(object|string $entity): ?string
    {
        if (!is_object($entity) && !class_exists($entity)) {
            return null;
        }

        return ObjectHelper::getRealClass(is_object($entity) ? get_class($entity) : $entity);
    }
}
