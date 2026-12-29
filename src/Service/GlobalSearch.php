<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Adds the global search box to a list query: every word of the term must match, each in
 * any field of the entity's SearchScope. `%` and `_` are taken literally.
 *
 * @internal
 */
class GlobalSearch
{
    private const ESCAPE = " ESCAPE '!'";

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ColumnPathQuery $pathQuery,
        private readonly SearchableFields $searchableFields,
        private readonly LikeExpressionBuilder $like,
    ) {}

    /**
     * @param class-string $entityClass
     * @return list<string> Dotted names of the searched fields
     */
    public function fieldNames(string $entityClass): array
    {
        return $this->searchableFields->forClass($entityClass)->allFields();
    }

    /**
     * @param class-string $entityClass The query's root entity, aliased "e"
     */
    public function apply(QueryBuilder $qb, string $entityClass, string $search): void
    {
        $words = $this->words($search);
        if ($words === []) {
            return;
        }

        $scope = $this->searchableFields->forClass($entityClass);
        if ($scope->isEmpty()) {
            return;
        }

        $expressions = array_map(
            fn (string $path): string => $this->like->text($entityClass, $path, $this->pathQuery->searchField($qb, $entityClass, $path)),
            $scope->paths,
        );

        foreach ($words as $i => $word) {
            $parameter = 'globalSearch' . $i;

            $qb->andWhere($qb->expr()->orX(...$this->matches($entityClass, $scope, $expressions, $i)))
                ->setParameter($parameter, '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%');
        }
    }

    /**
     * @return list<string>
     */
    private function words(string $search): array
    {
        // Invalid bytes would make the split fail, which would silently drop the search
        return preg_split('/\s+/u', mb_scrub($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * The alternatives any one of which makes word number $index match.
     *
     * @param class-string $entityClass
     * @param list<string> $expressions Searchable expressions of the entity and its to-one relations
     * @return list<string>
     */
    private function matches(string $entityClass, SearchScope $scope, array $expressions, int $index): array
    {
        $parameter = 'globalSearch' . $index;
        $matches = array_map(
            fn (string $expression): string => $expression . ' LIKE ' . $this->like->parameter($parameter) . self::ESCAPE,
            $expressions,
        );
        $metadata = $this->em->getClassMetadata($entityClass);

        foreach ($scope->collections as $association => $fields) {
            $matches[] = (string) $this->like->existsInCollection(
                'search' . $index . '_' . $association,
                $association,
                $metadata->getAssociationTargetClass($association),
                $fields,
                $parameter,
                likeSuffix: self::ESCAPE,
            );
        }

        return $matches;
    }
}
