<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service\Traits;

use Kachnitel\AdminBundle\Utils\EntityId;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use Kachnitel\AdminBundle\Service\LikeExpressionBuilder;

/**
 * Handles association filter types: relation and collection.
 *
 * @internal
 */
trait AssociationFilterTrait
{
    /**
     * Get filter context (operator and parameter name).
     *
     * @param array<string, mixed> $metadata
     * @return array{0: string, 1: string}
     */
    abstract protected function getFilterContext(string $column, array $metadata): array;

    abstract protected function likeExpressions(): LikeExpressionBuilder;

    abstract protected function leftJoinOnce(QueryBuilder $qb, string $join, string $alias): void;

    /**
     * @param array<string, mixed> $metadata
     */
    abstract private function dqlField(string $column, array $metadata): string;

    /**
     * Applies filtering logic for related entities, searching across configured fields using LIKE.
     *
     * Supports dot-notation nested paths (e.g. 'deep.label') by emitting additional
     * LEFT JOINs through intermediate associations and referencing the leaf field alias.
     *
     * Example for searchFields: ['title', 'deep.label']:
     *   LEFT JOIN e.middle rel_middle
     *   LEFT JOIN rel_middle.deep rel_middle_deep
     *   WHERE rel_middle.title LIKE :p OR rel_middle_deep.label LIKE :p
     *
     * @param array<string, mixed> $metadata
     */
    private function applyRelationFilter(QueryBuilder $qb, string $column, mixed $value, array $metadata): void
    {
        [, $paramName] = $this->getFilterContext($column, $metadata);
        $stringValue = is_scalar($value) ? (string) $value : '';

        /** @var array<string> $searchFields */
        $searchFields = $metadata['searchFields'] ?? ['id'];

        if (empty($searchFields)) {
            $searchFields = ['id'];
        }

        $primaryAlias = is_string($metadata['relationAlias'] ?? null) ? $metadata['relationAlias'] : 'rel_' . $column;
        $targetClass = is_string($metadata['targetClass'] ?? null) ? $metadata['targetClass'] : null;

        // A sort or an earlier path filter may have joined this relation already
        $this->leftJoinOnce($qb, $this->dqlField($column, $metadata), $primaryAlias);

        $orX = $qb->expr()->orX();

        foreach ($searchFields as $field) {
            if (str_contains($field, '.')) {
                $this->addNestedFieldCondition($qb, $orX, $primaryAlias, $field, $paramName, $targetClass);
            } else {
                $orX->add($qb->expr()->like(
                    $this->likeExpressions()->text($targetClass, $field, $primaryAlias . '.' . $field),
                    $this->likeExpressions()->parameter($paramName),
                ));
            }
        }

        // Also match by exact ID when value is numeric (supports `columnFilters[relation]=<id>` URLs)
        $idCondition = $this->exactIdCondition($qb, $targetClass, $primaryAlias, $paramName, $value);
        if ($idCondition !== null) {
            $orX->add($idCondition);
        }

        $qb->andWhere($orX)
            ->setParameter($paramName, '%' . $stringValue . '%');
    }

    /**
     * Recursively resolves a dot-notation path, emitting LEFT JOINs for each intermediate
     * association and adding a LIKE condition on the leaf field.
     *
     * Example: field='deep.label', baseAlias='rel_middle'
     *   → LEFT JOIN rel_middle.deep rel_middle_deep
     *   → orX: rel_middle_deep.label LIKE :param
     *
     * Deeper nesting (a.b.c.field) is handled recursively:
     *   → LEFT JOIN baseAlias.a  base_a
     *   → LEFT JOIN base_a.b     base_a_b
     *   → orX: base_a_b.c LIKE :param   (if 'c' is the leaf field)
     */
    private function addNestedFieldCondition(
        QueryBuilder $qb,
        Orx $orX,
        string $baseAlias,
        string $dotPath,
        string $paramName,
        ?string $targetClass = null,
    ): void {
        $parts = explode('.', $dotPath);
        $leafField = array_pop($parts);

        $currentAlias = $baseAlias;

        foreach ($parts as $assocSegment) {
            $nestedAlias = $currentAlias . '_' . $assocSegment;

            // Only add the JOIN if it has not been registered yet (avoids duplicate JOINs
            // when multiple search fields share the same intermediate association)
            $this->leftJoinOnce($qb, $currentAlias . '.' . $assocSegment, $nestedAlias);

            $currentAlias = $nestedAlias;
        }

        $orX->add($qb->expr()->like(
            $this->likeExpressions()->text($targetClass, $dotPath, $currentAlias . '.' . $leafField),
            $this->likeExpressions()->parameter($paramName),
        ));
    }

    /**
     * Applies filtering logic for collection associations using EXISTS subquery.
     *
     * Uses EXISTS for performance: no row multiplication, works with pagination,
     * and efficiently uses indexes on join tables.
     *
     * Supports dot-notation nested paths (e.g. 'relatedItem.display') by embedding
     * LEFT JOINs directly inside the EXISTS DQL string, keeping them scoped to the
     * subquery and avoiding conflicts with the outer QueryBuilder.
     *
     * Example for searchFields: ['name', 'relatedItem.display']:
     *   EXISTS (
     *     SELECT 1 FROM App\Entity\Item sub_items
     *     LEFT JOIN sub_items.relatedItem sub_items_relatedItem
     *     WHERE sub_items MEMBER OF e.items
     *       AND (sub_items.name LIKE :p OR sub_items_relatedItem.display LIKE :p)
     *   )
     *
     * @param array<string, mixed> $metadata
     */
    private function applyCollectionFilter(QueryBuilder $qb, string $column, mixed $value, array $metadata): void
    {
        [, $paramName] = $this->getFilterContext($column, $metadata);

        /** @var array<string> $searchFields */
        $searchFields = $metadata['searchFields'] ?? [];

        /** @var string|null $targetClass */
        $targetClass = $metadata['targetClass'] ?? null;

        if ($targetClass === null) {
            return;
        }

        $subAlias   = 'sub_' . $column;
        $conditions = [];

        // Also match by exact ID when value is numeric, so 'id' need not be in every
        // searchFields. Keeps `columnFilters[relation]=<id>` URLs (e.g. older collection
        // links, which admin_collection_url() no longer generates) working.
        $idCondition = $this->exactIdCondition($qb, $targetClass, $subAlias, $paramName, $value);
        if ($idCondition !== null) {
            $conditions[] = $idCondition;
        }

        $exists = $this->likeExpressions()->existsInCollection($subAlias, $column, $targetClass, $searchFields, $paramName, $conditions);

        if ($exists === null) {
            return;  // no searchFields AND non-numeric value → nothing to filter on
        }

        $qb->andWhere($exists);

        $stringValue = is_scalar($value) ? (string) $value : '';
        $qb->setParameter($paramName, '%' . $stringValue . '%');
    }

    /**
     * DQL matching the related entity by ID when $value is a complete ID, binding its parameter.
     */
    private function exactIdCondition(
        QueryBuilder $qb,
        ?string $targetClass,
        string $alias,
        string $paramName,
        mixed $value,
    ): ?string {
        $idField = 'id';
        $type = null;

        if ($targetClass !== null && class_exists($targetClass)) {
            $metadata = $qb->getEntityManager()->getClassMetadata($targetClass);
            $type = EntityId::boundType($metadata);
            if ($type !== null) {
                $idField = $metadata->getSingleIdentifierFieldName();
                $value = is_string($value) ? EntityId::coerce($metadata, $value) : null;
            }
        }

        if ($type === null ? !is_numeric($value) : $value === null) {
            return null;
        }

        $qb->setParameter($paramName . '_id', $type === null ? (int) $value : $value, $type);

        return sprintf('%s.%s = :%s_id', $alias, $idField, $paramName);
    }
}
