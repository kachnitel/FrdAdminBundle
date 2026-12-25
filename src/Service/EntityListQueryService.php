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

        if ($search) {
            $this->applyGlobalSearch($qb, $entityClass, $search);
        }

        foreach ($columnFilters as $column => $value) {
            if (!isset($filterMetadata[$column]) || $value === null || $value === '') {
                continue;
            }

            $metadata = $filterMetadata[$column];
            $path = is_string($metadata['path'] ?? null) ? $metadata['path'] : $column;

            if ($this->columnGuard->isDenied($entityClass, $column, $denied)
                || $this->columnGuard->isDenied($entityClass, $path, $denied)) {
                continue;
            }

            if ($path !== $column || str_contains($path, '.')) {
                $metadata['path'] = $path;
                $metadata['dqlField'] = $this->dqlPath($qb, $entityClass, $path);
                $metadata['relationAlias'] = 'rel_' . str_replace('.', '_', $path);
            }

            $this->applyColumnFilter($qb, $entityClass, $column, $value, $metadata);
        }

        $this->applyRestrictions($qb, $archiveDqlCondition, $scopeDqlCondition, $scopeParameters);

        $sortField = $this->columnGuard->sortField($entityClass, $sortBy, $denied);
        $qb->orderBy($this->dqlPath($qb, $entityClass, $sortField), $sortDirection);

        return $qb;
    }

    /**
     * DQL expression for a field or to-one path, adding the LEFT JOINs it needs.
     * Aliases follow the relation filter's "rel_a_b" convention so joins are shared.
     *
     * @param class-string $entityClass
     */
    private function dqlPath(QueryBuilder $qb, string $entityClass, string $path): string
    {
        $resolver = new ColumnPathResolver($this->em);

        if (!str_contains($path, '.') || !$resolver->isPath($entityClass, $path)) {
            return 'e.' . $path;
        }

        $resolved = $resolver->resolve($entityClass, $path);
        $parent = 'e';
        $alias = 'rel';

        foreach ($resolved->associations as $hop) {
            $alias .= '_' . $hop['property'];
            if (!$this->hasJoin($qb, $alias)) {
                $qb->leftJoin($parent . '.' . $hop['property'], $alias);
            }
            $parent = $alias;
        }

        return $parent . '.' . $resolved->leaf;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function dqlField(string $column, array $metadata): string
    {
        return is_string($metadata['dqlField'] ?? null) ? $metadata['dqlField'] : 'e.' . $column;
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
     * Fields the user may not see are left out, so the search (and any help text built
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
            if (in_array($type, ['string', 'text'], true) && !in_array($field, $denied, true)) {
                $fields[] = $field;
            }
        }

        // Related columns shown in the list are searched like the entity's own
        $resolver = new ColumnPathResolver($this->em);
        foreach ($resolver->configuredPaths($entityClass) as $column => $path) {
            $resolved = $resolver->resolve($entityClass, $path);
            if ($resolved->leafIsAssociation
                || $this->columnGuard->isDenied($entityClass, $column, $denied)
                || $this->columnGuard->isDenied($entityClass, $path, $denied)) {
                continue;
            }

            $type = $this->em->getClassMetadata($resolved->leafClass)->getTypeOfField($resolved->leaf);
            if (in_array($type, ['string', 'text'], true)) {
                $fields[] = $path;
            }
        }

        return $fields;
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

        $orX = $qb->expr()->orX();
        foreach ($searchableFields as $field) {
            $expression = $this->textExpression(null, $field, $this->dqlPath($qb, $entityClass, $field));
            $orX->add($qb->expr()->like($expression, $this->likeParameter('globalSearch')));
        }

        $qb->andWhere($orX)
            ->setParameter('globalSearch', '%' . $search . '%');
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
            if ($this->needsTextCast($class, $path)) {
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

    /**
     * @param class-string $class
     */
    private function needsTextCast(string $class, string $path): bool
    {
        $meta = $this->em->getClassMetadata($class);
        $parts = explode('.', $path);
        $leaf = array_pop($parts);

        foreach ($parts as $segment) {
            if (!$meta->hasAssociation($segment)) {
                return false;
            }
            $meta = $this->em->getClassMetadata($meta->getAssociationTargetClass($segment));
        }

        return $meta->hasField($leaf)
            && !in_array($meta->getTypeOfField($leaf), self::TEXT_TYPES, true);
    }
}
