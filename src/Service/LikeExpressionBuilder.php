<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Doctrine\Query\CastTextFunction;

/**
 * Builds the case-insensitive LIKE conditions shared by column filters and global search.
 *
 * @internal
 */
class LikeExpressionBuilder
{
    /** Doctrine types LIKE works on natively; anything else is cast to text first. */
    private const TEXT_TYPES = ['string', 'text', 'ascii_string'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ColumnPathQuery $pathQuery,
    ) {}

    /**
     * Left-hand side of a case-insensitive LIKE: LOWER($dqlExpr), with $dqlExpr first
     * wrapped in ADMIN_CAST_TEXT() when the field at $path (dot-notation allowed, relative
     * to $class) is not a native text type, so LIKE works on PostgreSQL
     * ("operator does not exist: integer ~~ unknown"). Pair with parameter().
     */
    public function text(?string $class, string $path, string $dqlExpr): string
    {
        if ($class !== null) {
            /** @var class-string $class */
            if ($this->pathQuery->isNonTextField($class, $path, self::TEXT_TYPES)) {
                $this->em->getConfiguration()->addCustomStringFunction(CastTextFunction::NAME, CastTextFunction::class);
                $dqlExpr = CastTextFunction::NAME . '(' . $dqlExpr . ')';
            }
        }

        return 'LOWER(' . $dqlExpr . ')';
    }

    /**
     * Right-hand side of a case-insensitive LIKE: lowercases the bound pattern in the
     * database, so both sides use the same collation rules.
     */
    public function parameter(string $paramName): string
    {
        return 'LOWER(:' . $paramName . ')';
    }

    /**
     * EXISTS condition matching any search field (or extra condition) of a collection's items.
     *
     * @param array<string> $searchFields
     * @param list<string>  $conditions   Extra conditions, OR-ed with the field matches
     * @param string        $likeSuffix   Appended to every LIKE, e.g. an ESCAPE clause
     */
    public function existsInCollection(
        string $subAlias,
        string $column,
        string $targetClass,
        array $searchFields,
        string $paramName,
        array $conditions = [],
        string $likeSuffix = '',
    ): ?string {
        $subqueryJoins = []; // keyed by alias to deduplicate shared intermediates
        $matches       = [];

        foreach ($searchFields as $field) {
            if (str_contains($field, '.')) {
                [$joins, $condition] = $this->buildNestedCollectionCondition($subAlias, $field, $paramName, $targetClass);

                // Merge joins, deduplicating by alias (same key = same JOIN string)
                $subqueryJoins = array_merge($subqueryJoins, $joins);
            } else {
                $condition = sprintf(
                    '%s LIKE %s',
                    $this->text($targetClass, $field, $subAlias . '.' . $field),
                    $this->parameter($paramName),
                );
            }

            $matches[] = $condition . $likeSuffix;
        }

        $conditions = [...$matches, ...$conditions];

        if ($conditions === []) {
            return null;
        }

        return sprintf(
            'EXISTS (SELECT 1 FROM %s %s%s WHERE %s MEMBER OF e.%s AND (%s))',
            $targetClass,
            $subAlias,
            $subqueryJoins ? ' ' . implode(' ', $subqueryJoins) : '',
            $subAlias,
            $column,
            implode(' OR ', $conditions),
        );
    }

    /**
     * Resolves a dot-notation field path relative to a collection sub-alias, producing:
     *   - an ordered, alias-keyed map of DQL LEFT JOIN strings (deduplication-safe)
     *   - a LIKE condition string on the leaf field
     *
     * Example: field='relatedItem.display', subAlias='sub_items', paramName='p'
     *   joins:     ['sub_items_relatedItem' => 'LEFT JOIN sub_items.relatedItem sub_items_relatedItem']
     *   condition: 'sub_items_relatedItem.display LIKE :p'
     *
     * Deeper nesting (a.b.c) is handled iteratively:
     *   joins:     ['sub_items_a' => 'LEFT JOIN sub_items.a sub_items_a',
     *               'sub_items_a_b' => 'LEFT JOIN sub_items_a.b sub_items_a_b']
     *   condition: 'sub_items_a_b.c LIKE :p'
     *
     * The returned JOIN strings are embedded directly into the EXISTS subquery DQL so that
     * Doctrine resolves them within the correct scope — NOT added to the outer QueryBuilder.
     *
     * @return array{0: array<string, string>, 1: string}
     */
    private function buildNestedCollectionCondition(
        string $subAlias,
        string $dotPath,
        string $paramName,
        ?string $targetClass = null,
    ): array {
        $parts        = explode('.', $dotPath);
        $leafField    = array_pop($parts);
        $currentAlias = $subAlias;
        $joins        = [];

        foreach ($parts as $assocSegment) {
            $nestedAlias         = $currentAlias . '_' . $assocSegment;
            $joins[$nestedAlias] = sprintf('LEFT JOIN %s.%s %s', $currentAlias, $assocSegment, $nestedAlias);
            $currentAlias        = $nestedAlias;
        }

        $condition = sprintf(
            '%s LIKE %s',
            $this->text($targetClass, $dotPath, $currentAlias . '.' . $leafField),
            $this->parameter($paramName),
        );

        return [$joins, $condition];
    }
}
