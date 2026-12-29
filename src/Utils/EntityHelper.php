<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Utils;

/**
 * Single source of truth for "pick a human-readable label for this entity".
 *
 * Used by breadcrumbs, the admin_entity_label() Twig function (show/edit pages,
 * previews, collections) and the inline-add auto-select label.
 *
 * @internal
 */
class EntityHelper
{
    /**
     * Candidates tried in order; each is read via get{Prop}() first, then as a public property.
     *
     * Also the order in which relation filters auto-detect their search field
     * (first one that is a mapped Doctrine field), so what is searched matches what is shown.
     */
    public const LABEL_PROPERTIES = ['label', 'name', 'title', 'value'];

    /**
     * Get a human-readable label for an entity.
     *
     * Priority:
     *   0. $customGetter method (if provided)
     *   1. label  (getLabel() / public $label)
     *   2. name   (getName()  / public $name)
     *   3. title  (getTitle() / public $title)
     *   4. value  (getValue() / public $value)
     *   5. __toString()
     *   6. '#' . id (getId() / public $id)
     *   7. Short class name
     *
     * A candidate that is missing, null, empty, not stringable, or that throws
     * is skipped and the next one is tried.
     *
     * @param string|null $customGetter Method name tried before the chain (e.g. 'getDisplayName')
     */
    public static function getEntityLabel(object $entity, ?string $customGetter = null): string
    {
        return self::fromCustomGetter($entity, $customGetter)
            ?? self::fromLabelProperties($entity)
            ?? self::fromToString($entity)
            ?? self::fromId($entity)
            ?? ObjectHelper::getClassName($entity);
    }

    private static function fromCustomGetter(object $entity, ?string $customGetter): ?string
    {
        return $customGetter !== null ? self::callGetter($entity, $customGetter) : null;
    }

    private static function fromLabelProperties(object $entity): ?string
    {
        foreach (self::LABEL_PROPERTIES as $prop) {
            $label = self::callGetter($entity, 'get' . ucfirst($prop))
                ?? self::readPublicProperty($entity, $prop);

            if ($label !== null) {
                return $label;
            }
        }

        return null;
    }

    private static function fromToString(object $entity): ?string
    {
        if (!method_exists($entity, '__toString')) {
            return null;
        }

        try {
            return self::nonEmpty((string) $entity);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function fromId(object $entity): ?string
    {
        $id = self::callGetter($entity, 'getId') ?? self::readPublicProperty($entity, 'id');

        return $id !== null ? '#' . $id : null;
    }

    private static function callGetter(object $entity, string $method): ?string
    {
        if (!method_exists($entity, $method)) {
            return null;
        }

        try {
            return self::nonEmpty(ObjectHelper::stringify($entity->$method()));
        } catch (\Throwable) {
            return null;
        }
    }

    private static function readPublicProperty(object $entity, string $property): ?string
    {
        return isset($entity->$property) ? self::nonEmpty(ObjectHelper::stringify($entity->$property)) : null;
    }

    private static function nonEmpty(string $value): ?string
    {
        return $value !== '' ? $value : null;
    }
}
