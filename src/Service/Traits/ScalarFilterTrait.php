<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service\Traits;

use Doctrine\ORM\QueryBuilder;

/**
 * Handles scalar filter types: text, number, boolean, enum.
 */
trait ScalarFilterTrait
{
    /**
     * Get filter context (operator and parameter name).
     *
     * @param array<string, mixed> $metadata
     * @return array{0: string, 1: string}
     */
    abstract protected function getFilterContext(string $column, array $metadata): array;

    /**
     * DQL expression the filter on $column compares against.
     *
     * @param array<string, mixed> $metadata
     */
    abstract private function dqlField(string $column, array $metadata): string;

    /**
     * Right-hand side of a case-insensitive LIKE for the bound parameter $paramName.
     */
    abstract protected function likeParameter(string $paramName): string;

    /**
     * Applies filtering logic for text columns (handles LIKE and exact/custom operators).
     *
     * LIKE is case-insensitive: callers pass a LOWER()-wrapped $fieldExpression (see
     * textExpression()), and the bound pattern is lowercased by the database.
     *
     * @param array<string, mixed> $metadata
     */
    private function applyTextFilter(
        QueryBuilder $qb,
        string $column,
        mixed $value,
        array $metadata,
        ?string $fieldExpression = null,
    ): void
    {
        [$operator, $paramName] = $this->getFilterContext($column, $metadata);
        $stringValue = is_scalar($value) ? (string) $value : '';

        if ($operator === 'LIKE') {
            $qb->andWhere($qb->expr()->like(
                $fieldExpression ?? ('LOWER(' . $this->dqlField($column, $metadata) . ')'),
                $this->likeParameter($paramName),
            ))->setParameter($paramName, '%' . $stringValue . '%');
        } else {
            $qb->andWhere($this->dqlField($column, $metadata) . ' ' . $operator . ' :' . $paramName)
                ->setParameter($paramName, $value);
        }
    }

    /**
     * Applies simple equality/comparison filtering for Number, Boolean, and Enum types.
     *
     * @param array<string, mixed> $metadata
     */
    private function applySimpleFilter(QueryBuilder $qb, string $column, mixed $value, array $metadata): void
    {
        [$operator, $paramName] = $this->getFilterContext($column, $metadata);

        if ($operator === 'IN') {
            $values = $this->parseMultiSelectValue($value);
            if (empty($values)) {
                return;
            }

            $qb->andWhere($qb->expr()->in($this->dqlField($column, $metadata), ':' . $paramName))
                ->setParameter($paramName, $values);
            return;
        }

        $qb->andWhere($this->dqlField($column, $metadata) . ' ' . $operator . ' :' . $paramName)
            ->setParameter($paramName, $value);
    }

    /**
     * Parse multi-select value from JSON array string or array.
     *
     * @return array<string|int>
     */
    private function parseMultiSelectValue(mixed $value): array
    {
        if (is_array($value)) {
            return $this->filterMultiSelectItems($value);
        }

        if (!is_string($value) || $value === '') {
            return [];
        }

        return $this->parseMultiSelectString($value);
    }

    /**
     * @param array<mixed> $items
     * @return array<string|int>
     */
    private function filterMultiSelectItems(array $items): array
    {
        $values = [];
        foreach ($items as $item) {
            if (is_int($item) || is_string($item)) {
                $values[] = $item;
            } elseif (is_scalar($item)) {
                $values[] = (string) $item;
            }
            // arrays/objects: dropped — never valid IN() values
        }

        return $values;
    }

    /**
     * @return array<string|int>
     */
    private function parseMultiSelectString(string $value): array
    {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $this->filterMultiSelectItems($decoded);
        }

        return [$value];
    }
}
