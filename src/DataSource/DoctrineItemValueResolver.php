<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Doctrine\ORM\Mapping as ORM;

/**
 * Resolves a property value from a Doctrine entity using a multi-path fallback strategy:
 *
 *   1. Doctrine field        — ORM\ClassMetadata::getFieldValue()
 *   2. Doctrine association  — ORM\ClassMetadata::getFieldValue()
 *   3. getX() getter method  — conventional PHP getter
 *   4. isX() getter method   — boolean getter convention
 *   5. null                  — no resolution path found
 *
 * BackedEnum field values are normalised to their backing scalar (string|int) so
 * all downstream consumers — list templates, show-page templates, and filters —
 * receive a consistent type regardless of how the value was retrieved.
 *
 * The caller is responsible for the custom-column null-short-circuit
 * (custom columns have no backing Doctrine field; their value is always null
 * and rendered entirely by a Twig template).
 *
 * @internal
 */
class DoctrineItemValueResolver
{
    /**
     * Resolve a field value from an entity instance.
     *
     * @param ORM\ClassMetadata<object> $metadata
     */
    public function resolve(object $item, string $field, ORM\ClassMetadata $metadata): mixed
    {
        if ($metadata->hasField($field)) {
            $value = $metadata->getFieldValue($item, $field);

            if ($value instanceof \BackedEnum) {
                return $value->value;
            }

            return $value;
        }

        if ($metadata->hasAssociation($field)) {
            return $metadata->getFieldValue($item, $field);
        }

        $getter = 'get' . ucfirst($field);
        if (method_exists($item, $getter)) {
            return $item->$getter();
        }

        $isGetter = 'is' . ucfirst($field);
        if (method_exists($item, $isGetter)) {
            return $item->$isGetter();
        }

        return null;
    }
}
