<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Kachnitel\AdminBundle\Doctrine\Query\CastTextFunction;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Service\Traits\AssociationFilterTrait;
use Kachnitel\AdminBundle\Service\Traits\DateFilterTrait;
use Kachnitel\AdminBundle\Service\Traits\ScalarFilterTrait;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\ExcessiveParameterList;

/**
 * Service responsible for building database queries for entity lists.
 *
 * Columns the current user may not see (#[ColumnPermission] ADMIN_SHOW denied) are kept out
 * of search, filters and sorting; that policy lives in ListQueryColumnGuard.
 */
class EntityListQueryService
{
    use ScalarFilterTrait;
    use DateFilterTrait;
    use AssociationFilterTrait;

    /** Doctrine types LIKE works on natively; anything else is cast to text first. */
    private const TEXT_TYPES = ['string', 'text', 'ascii_string'];

    public function __construct(
        private EntityManagerInterface $em,
        private ListQueryColumnGuard $columnGuard,
        private ColumnPathQuery $pathQuery,
    ) {}

    /**
     * Get filtered, sorted, and paginated entities.
     *
     * @param class-string $entityClass Full entity class name
     * @param array<string, mixed> $columnFilters
     * @param array<string, array<string, mixed>> $filterMetadata
     * @param string|null $archiveDqlCondition Pre-built DQL WHERE fragment from ArchiveService
     *                                         (e.g. 'e.deletedAt IS NULL' or 'e.archived = false')
     * @param string|null $scopeDqlCondition   Pre-built DQL WHERE fragment from CollectionScopeResolver
     *                                         restricting the list to one owner's collection
     * @param array<string, mixed> $scopeParameters Bound parameters for $scopeDqlCondition
     * @return array{entities: array<object>, total: int, page: int}
     *
     */
    #[SuppressWarnings(ExcessiveParameterList::class)]
    public function getEntities(
        string $entityClass,
        ?string $repositoryMethod,
        string $search,
        array $columnFilters,
        array $filterMetadata,
        string $sortBy,
        string $sortDirection,
        int $page,
        int $itemsPerPage,
        ?string $archiveDqlCondition = null,
        ?string $scopeDqlCondition = null,
        array $scopeParameters = [],
    ): array {
        $qb = $this->buildQuery(
            $entityClass,
            $repositoryMethod,
            $search,
            $columnFilters,
            $filterMetadata,
            $sortBy,
            $sortDirection,
            $archiveDqlCondition,
            $scopeDqlCondition,
            $scopeParameters,
        );

        $page = max(1, $page);

        $qb->setFirstResult(($page - 1) * $itemsPerPage)
            ->setMaxResults($itemsPerPage);

        $paginator = new Paginator($qb, fetchJoinCollection: true);
        $total = $paginator->count();

        $totalPages = $total > 0 ? (int) ceil($total / $itemsPerPage) : 0;
        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
            $qb->setFirstResult(($page - 1) * $itemsPerPage);
            $paginator = new Paginator($qb, fetchJoinCollection: true);
        }

        /** @var array<object> $entities */
        $entities = iterator_to_array($paginator->getIterator());
        $this->pathQuery->preload($entityClass, $entities);

        return [
            'entities' => $entities,
            'total' => $total,
            'page' => $page,
        ];
    }

    /**
     * Build the base query with filters and sorting.
     *
     * @param class-string $entityClass
     * @param array<string, mixed> $columnFilters
     * @param array<string, array<string, mixed>> $filterMetadata
     * @param string|null $archiveDqlCondition Pre-built DQL WHERE fragment from ArchiveService
     * @param string|null $scopeDqlCondition   Pre-built DQL WHERE fragment from CollectionScopeResolver
     * @param array<string, mixed> $scopeParameters Bound parameters for $scopeDqlCondition
     */
    public function buildQuery(
        string $entityClass,
        ?string $repositoryMethod,
        string $search,
        array $columnFilters,
        array $filterMetadata,
        string $sortBy,
        string $sortDirection,
        ?string $archiveDqlCondition = null,
        ?string $scopeDqlCondition = null,
        array $scopeParameters = [],
    ): QueryBuilder {
        /** @var \Doctrine\ORM\EntityRepository<object> $repository */
        $repository = $this->em->getRepository($entityClass);

        if ($repositoryMethod === null || $repositoryMethod === '') {
            $qb = $repository->createQueryBuilder('e');
        } elseif (method_exists($repository, $repositoryMethod)) {
            /** @var QueryBuilder $qb */
            $qb = $repository->{$repositoryMethod}();
        } else {
            throw new \LogicException(sprintf(
                'Repository method "%s::%s()" does not exist.',
                $repository::class,
                $repositoryMethod,
            ));
        }

        $denied = $this->columnGuard->deniedColumns($entityClass);

        if ($search !== '') {
            $this->applyGlobalSearch($qb, $entityClass, $search);
        }

        $this->applyColumnFilters($qb, $entityClass, $columnFilters, $filterMetadata, $denied);

        $this->applyRestrictions($qb, $archiveDqlCondition, $scopeDqlCondition, $scopeParameters);

        $sortField = $this->columnGuard->sortField($entityClass, $sortBy, $denied);
        $qb->orderBy($this->pathQuery->field($qb, $entityClass, $sortField), $sortDirection);

        return $qb;
    }

    /**
     * @param class-string $entityClass
     * @param array<string, mixed> $columnFilters
     * @param array<string, array<string, mixed>> $filterMetadata
     * @param list<string> $denied
     */
    private function applyColumnFilters(
        QueryBuilder $qb,
        string $entityClass,
        array $columnFilters,
        array $filterMetadata,
        array $denied,
    ): void {
        foreach ($columnFilters as $column => $value) {
            if (!isset($filterMetadata[$column]) || $value === null || $value === '') {
                continue;
            }

            $metadata = $this->pathQuery->filterTarget($qb, $entityClass, $column, $filterMetadata[$column], $denied);
            if ($metadata !== null) {
                $this->applyColumnFilter($qb, $entityClass, $column, $value, $metadata);
            }
        }
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function dqlField(string $column, array $metadata): string
    {
        return is_string($metadata['dqlField'] ?? null) ? $metadata['dqlField'] : 'e.' . $column;
    }

    protected function leftJoinOnce(QueryBuilder $qb, string $join, string $alias): void
    {
        $this->pathQuery->leftJoinOnce($qb, $join, $alias);
    }

    /**
     * Apply pre-built archive and collection-scope restrictions to the list query.
     *
     * @param array<string, mixed> $scopeParameters
     */
    private function applyRestrictions(
        QueryBuilder $qb,
        ?string $archiveDqlCondition,
        ?string $scopeDqlCondition,
        array $scopeParameters,
    ): void {
        if ($archiveDqlCondition !== null) {
            $qb->andWhere($archiveDqlCondition);
        }

        if ($scopeDqlCondition === null) {
            return;
        }

        $qb->andWhere($scopeDqlCondition);
        foreach ($scopeParameters as $name => $value) {
            $qb->setParameter($name, $value);
        }
    }

    /**
     * Return the names of entity fields included in global search.
     *
     * Only fields the list shows are searched. Fields the user may not see are left out, so the search (and any help text built
     * from this list) never covers them.
     *
     * @param class-string $entityClass
     * @return array<string>
     */
    public function getSearchableFieldNames(string $entityClass): array
    {
        $metadata = $this->em->getClassMetadata($entityClass);
        $denied = $this->columnGuard->deniedColumns($entityClass);
        $fields = [];

        foreach ($metadata->getFieldNames() as $field) {
            $type = $metadata->getTypeOfField($field);
            if (in_array($type, ['string', 'text'], true)
                && !in_array($field, $denied, true)
                && $this->pathQuery->isListed($entityClass, $field)) {
                $fields[] = $field;
            }
        }

        // Related columns and relation cells shown in the list are searched like the entity's own
        return array_values(array_unique([
            ...$fields,
            ...$this->pathQuery->relationSearchPaths($entityClass, $denied),
            ...$this->pathQuery->collectionSearchPaths($entityClass, $denied),
            ...$this->pathQuery->searchablePaths($entityClass, $denied),
        ]));
    }

    /**
     * @param class-string $entityClass
     */
    private function applyGlobalSearch(QueryBuilder $qb, string $entityClass, string $search): void
    {
        $searchableFields = $this->getSearchableFieldNames($entityClass);

        if (empty($searchableFields)) {
            return;
        }

        $metadata = $this->em->getClassMetadata($entityClass);
        $expressions = [];
        $collections = [];

        foreach ($searchableFields as $field) {
            [$root, $rest] = explode('.', $field, 2) + [1 => ''];

            if ($rest !== '' && $metadata->hasAssociation($root) && $metadata->isCollectionValuedAssociation($root)) {
                $collections[$root][] = $rest;
                continue;
            }

            $expressions[] = $this->textExpression(null, $field, $this->pathQuery->field($qb, $entityClass, $field));
        }

        // Every word must match, each in any searched field
        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            $parameter = 'globalSearch' . $i;
            $orX = $qb->expr()->orX();
            foreach ($expressions as $expression) {
                $orX->add($expression . ' LIKE ' . $this->likeParameter($parameter) . " ESCAPE '!'");
            }

            foreach ($collections as $association => $fields) {
                $orX->add((string) $this->collectionExists(
                    'search' . $i . '_' . $association,
                    $association,
                    $metadata->getAssociationTargetClass($association),
                    $fields,
                    $parameter,
                    likeSuffix: " ESCAPE '!'",
                ));
            }

            $qb->andWhere($orX)
                ->setParameter($parameter, '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%');
        }
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function applyColumnFilter(QueryBuilder $qb, string $entityClass, string $column, mixed $value, array $metadata): void
    {
        $metadata = $this->columnGuard->restrictAssociationSearchFields($metadata);
        if ($metadata === null) {
            return;
        }

        $this->applyFilterByType($qb, $entityClass, $column, $value, $metadata);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function applyFilterByType(QueryBuilder $qb, string $entityClass, string $column, mixed $value, array $metadata): void
    {
        $type = $metadata['type'];

        switch ($type) {
            case ColumnFilter::TYPE_TEXT:
                $path = is_string($metadata['path'] ?? null) ? $metadata['path'] : $column;
                $expression = $this->textExpression($entityClass, $path, $this->dqlField($column, $metadata));
                $this->applyTextFilter($qb, $column, $value, $metadata, $expression);
                break;
            case ColumnFilter::TYPE_NUMBER:
            case ColumnFilter::TYPE_BOOLEAN:
            case ColumnFilter::TYPE_ENUM:
                $this->applySimpleFilter($qb, $column, $value, $metadata);
                break;
            case ColumnFilter::TYPE_DATE:
                $this->applyDateFilter($qb, $column, $value, $metadata);
                break;
            case ColumnFilter::TYPE_DATERANGE:
                $this->applyDateRangeFilter($qb, $column, $value, $metadata);
                break;
            case ColumnFilter::TYPE_RELATION:
                $this->applyRelationFilter($qb, $column, $value, $metadata);
                break;
            case ColumnFilter::TYPE_COLLECTION:
                $this->applyCollectionFilter($qb, $column, $value, $metadata);
                break;
        }
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array{0: string, 1: string}
     */
    protected function getFilterContext(string $column, array $metadata): array
    {
        $operator = is_string($metadata['operator'] ?? null) ? $metadata['operator'] : '=';
        $paramName = 'filter_' . str_replace('.', '_', $column);

        return [$operator, $paramName];
    }

    /**
     * Builds the left-hand side of a case-insensitive LIKE: LOWER($dqlExpr), with $dqlExpr
     * first wrapped in ADMIN_CAST_TEXT() when the field at $path (dot-notation allowed,
     * relative to $class) is not a native text type, so LIKE works on PostgreSQL
     * ("operator does not exist: integer ~~ unknown"). Pair with likeParameter().
     */
    protected function textExpression(?string $class, string $path, string $dqlExpr): string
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
    protected function likeParameter(string $paramName): string
    {
        return 'LOWER(:' . $paramName . ')';
    }
}
