<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Utils;

use Doctrine\Persistence\Proxy;

/**
 * @internal
 */
class ObjectHelper
{
    /**
     * Get the class name of an object or class-string without the namespace.
     *
     * @param object|class-string $objectOrClass
     */
    public static function getClassName(object|string $objectOrClass): string
    {
        return (new \ReflectionClass($objectOrClass))->getShortName();
    }

    /**
     * Get the real class name, unwrapping Doctrine proxies.
     *
     * @param class-string|object $classOrObject
     * @return class-string
     */
    public static function getRealClass(string|object $classOrObject): string
    {
        // 1. If it's an object, use the fast native operator
        if (is_object($classOrObject)) {
            if ($classOrObject instanceof Proxy) {
                $parent = get_parent_class($classOrObject);
                return $parent !== false ? $parent : $classOrObject::class;
            }
            return $classOrObject::class;
        }

        // 2. If it's a string, we MUST use the function
        // (The 3rd parameter 'true' allows it to check strings and triggers autoloading)
        if (is_subclass_of($classOrObject, Proxy::class, true)) {
            $parent = get_parent_class($classOrObject);
            return $parent !== false ? $parent : $classOrObject;
        }

        return $classOrObject;
    }

    /**
     * Cast scalars and Stringables to string; anything else becomes ''.
     */
    public static function stringify(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
