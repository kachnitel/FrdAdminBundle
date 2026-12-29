<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service\Traits;

use Doctrine\ORM\QueryBuilder;

/**
 * Handles date and daterange filter types.
 *
 * @internal
 */
trait DateFilterTrait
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
     * Applies filtering logic for date/time columns.
     * For single date selection, matches the exact day (from 00:00:00 to 23:59:59).
     *
     * @param array<string, mixed> $metadata
     */
    private function applyDateFilter(QueryBuilder $qb, string $column, mixed $value, array $metadata): void
    {
        [, $paramName] = $this->getFilterContext($column, $metadata);

        $dateValue = $value instanceof \DateTimeInterface
            ? $value
            : new \DateTime(is_scalar($value) ? (string) $value : '');

        $startOfDay = \DateTime::createFromInterface($dateValue)->setTime(0, 0, 0);
        $endOfDay = \DateTime::createFromInterface($dateValue)->setTime(23, 59, 59);

        $qb->andWhere($this->dqlField($column, $metadata) . ' BETWEEN :' . $paramName . '_start AND :' . $paramName . '_end')
            ->setParameter($paramName . '_start', $startOfDay)
            ->setParameter($paramName . '_end', $endOfDay);
    }

    /**
     * Applies filtering logic for date range columns.
     * Expects value as JSON with 'from' and/or 'to' keys.
     *
     * @param array<string, mixed> $metadata
     */
    private function applyDateRangeFilter(QueryBuilder $qb, string $column, mixed $value, array $metadata): void
    {
        [, $paramName] = $this->getFilterContext($column, $metadata);

        $range = is_string($value) ? json_decode($value, true) : $value;

        if (!is_array($range)) {
            return;
        }

        $from = $range['from'] ?? null;
        $to = $range['to'] ?? null;

        $this->applyDateRangeBoundary($qb, $this->dqlField($column, $metadata), $paramName, $from, false);
        $this->applyDateRangeBoundary($qb, $this->dqlField($column, $metadata), $paramName, $to, true);
    }

    private function createDate(mixed $value): \DateTimeInterface
    {
        return $value instanceof \DateTimeInterface
            ? $value
            : new \DateTime(is_scalar($value) ? (string) $value : '');
    }

    private function applyDateRangeBoundary(
        QueryBuilder $qb,
        string $field,
        string $paramName,
        mixed $value,
        bool $isEnd
    ): void {
        if ($value === null || $value === '') {
            return;
        }

        $date = $this->createDate($value);
        $time = $isEnd ? [23, 59, 59] : [0, 0, 0];
        $operator = $isEnd ? '<=' : '>=';
        $suffix = $isEnd ? 'to' : 'from';
        $date = \DateTime::createFromInterface($date)->setTime(...$time);

        $qb->andWhere($field . ' ' . $operator . ' :' . $paramName . '_' . $suffix)
            ->setParameter($paramName . '_' . $suffix, $date);
    }
}
