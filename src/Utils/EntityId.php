<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Utils;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Parameter;

/**
 * Single source of truth for entity identifiers: which ones are supported (single-column
 * integer, UUID and ULID) and how values from URLs, LiveProps and entities are normalized.
 *
 * @internal
 */
final class EntityId
{
    private const UUID = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    private const ULID = '[0-7][0-9a-hjkmnp-tv-zA-HJKMNP-TV-Z]{25}';

    /** Requirement for the {id} placeholder of the entity routes. */
    public const ROUTE_REQUIREMENT = '\d+|' . self::UUID . '|' . self::ULID;

    private const INTEGER_TYPES = ['integer', 'smallint', 'bigint'];

    private const STRING_ID_PATTERNS = ['uuid' => self::UUID, 'ulid' => self::ULID];

    /** An entity's identifier value as int or string; UID objects are stringified. */
    public static function normalize(mixed $id): int|string|null
    {
        if ($id instanceof \Stringable) {
            return (string) $id;
        }

        return is_int($id) || is_string($id) ? $id : null;
    }

    /** Digit strings (as received from a URL) become int, anything else is unchanged. */
    public static function fromRequest(int|string $id): int|string
    {
        return is_string($id) ? self::toInt($id) ?? $id : $id;
    }

    /**
     * The identifier in the form find() accepts, or null when no entity of this class can have it.
     *
     * @param ClassMetadata<object> $metadata
     */
    public static function coerce(ClassMetadata $metadata, int|string $id): int|string|null
    {
        if ($metadata->isIdentifierComposite) {
            return $id;
        }

        $type = $metadata->getTypeOfField($metadata->getSingleIdentifierFieldName());

        if (in_array($type, self::INTEGER_TYPES, true)) {
            return is_int($id) ? $id : self::toInt($id);
        }

        $pattern = self::STRING_ID_PATTERNS[(string) $type] ?? null;

        if ($pattern === null) {
            return $id;
        }

        return preg_match('/^(?:' . $pattern . ')$/D', (string) $id) === 1 ? (string) $id : null;
    }

    /**
     * The Doctrine type name when the identifier needs that type to be bound in a query.
     *
     * @param ClassMetadata<object> $metadata
     */
    public static function boundType(ClassMetadata $metadata): ?string
    {
        if ($metadata->isIdentifierComposite) {
            return null;
        }

        $type = $metadata->getTypeOfField($metadata->getSingleIdentifierFieldName());

        return $type !== null && isset(self::STRING_ID_PATTERNS[$type]) ? $type : null;
    }

    /**
     * The value to bind for an ID, typed when the column needs it (UUID, ULID).
     *
     * @param ClassMetadata<object> $metadata
     */
    public static function queryValue(ClassMetadata $metadata, string $name, int|string $id): int|string|Parameter
    {
        $type = self::boundType($metadata);

        return $type === null ? $id : new Parameter($name, $id, $type);
    }

    private static function toInt(string $id): ?int
    {
        if (preg_match('/^-?\d+$/D', $id) !== 1 || !is_numeric($id)) {
            return null;
        }

        $number = +$id;

        return is_int($number) ? $number : null;
    }
}
