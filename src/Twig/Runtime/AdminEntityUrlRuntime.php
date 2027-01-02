<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Runtime;

use Kachnitel\AdminBundle\Utils\EntityId;
use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\AdminBundle\Utils\CollectionScopeParameter;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\Text;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\ExcessiveParameterList;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * Runtime for generating admin URLs for related entities and collections.
 *
 * Collection links carry a CollectionScopeParameter (`?collection=Owner:id:property`)
 * rather than a column filter, so the index page lists exactly the rows the collection
 * dialog shows — CollectionScopeResolver authorizes and applies the same scope for both.
 *
 * @internal
 */
class AdminEntityUrlRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly AdminRouteRuntime $adminRouteRuntime,
        private readonly ?EntityDiscoveryService $entityDiscovery = null,
        private readonly ?EntityManagerInterface $em = null,
    ) {}

    /**
     * Get a URL to the admin page for a single related entity.
     *
     * Tries the "show" route first, falls back to the "index" route with an id filter.
     * Returns null when the entity's class has no #[Admin] attribute.
     */
    public function getEntityAdminUrl(object $relatedEntity, bool $checkAccess = true): ?string
    {
        if ($this->entityDiscovery === null) {
            return null;
        }

        $entityClass = ObjectHelper::getRealClass($relatedEntity);

        if (!$this->entityDiscovery->isAdminEntity($entityClass)) {
            return null;
        }

        $shortName  = ObjectHelper::getClassName($entityClass);
        $entitySlug = Text::slugify($shortName);
        $entityId   = method_exists($relatedEntity, 'getId') ? EntityId::normalize($relatedEntity->getId()) : null;

        return $this->tryShowUrl($entityClass, $shortName, $entitySlug, $entityId, $checkAccess)
            ?? $this->tryIndexUrl($entityClass, $shortName, $entitySlug, $entityId, $checkAccess);
    }

    /**
     * Get a URL to the target entity's admin list, scoped to the given entity's
     * collection property.
     *
     * Works for OneToMany and both ManyToMany variants. Returns null when the property
     * is not a collection, the owner or target has no #[Admin] attribute, the owner has
     * no id yet, or (with $checkAccess) the target's index is not accessible.
     *
     * @param array<string, mixed> $queryParameters Additional list query parameters
     * @param array<string, mixed>|null $columnFilters List column filters
     * @param string|null $search List search term
     * @param string|null $sortBy List sort column
     * @param string|null $sortDirection List sort direction
     * @param int|null $page List page number
     * @param int|null $itemsPerPage Number of rows per page
     * @param bool|null $showArchived Whether to include archived rows
     */
    #[SuppressWarnings(ExcessiveParameterList::class)]
    public function getCollectionAdminUrl(
        object $entity,
        string $property,
        bool $checkAccess = true,
        array $queryParameters = [],
        ?array $columnFilters = null,
        ?string $search = null,
        ?string $sortBy = null,
        ?string $sortDirection = null,
        ?int $page = null,
        ?int $itemsPerPage = null,
        ?bool $showArchived = null,
    ): ?string {
        $targetClass = $this->resolveCollectionTarget($entity, $property);
        $ownerId     = method_exists($entity, 'getId') ? EntityId::normalize($entity->getId()) : null;

        if ($targetClass === null || (!is_int($ownerId) && !is_string($ownerId))) {
            return null;
        }

        $targetShortName = ObjectHelper::getClassName($targetClass);
        $route           = $this->getIndexRoute($targetClass, $targetShortName, $checkAccess);
        if ($route === null) {
            return null;
        }

        $listParameters = array_filter([
            'columnFilters' => $columnFilters,
            'search' => $search,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
            'page' => $page,
            'itemsPerPage' => $itemsPerPage,
            'showArchived' => $showArchived,
        ], static fn (mixed $value): bool => $value !== null);

        $parameters = array_replace(
            $queryParameters,
            $listParameters,
            [
                'entitySlug'                        => Text::slugify($targetShortName),
                CollectionScopeParameter::QUERY_KEY => CollectionScopeParameter::encode(
                    ObjectHelper::getRealClass($entity),
                    $ownerId,
                    $property,
                ),
            ],
        );

        return $this->router->generate($route, $parameters);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    /**
     * The collection's target class when both it and the owner are #[Admin] entities
     * (CollectionScopeResolver 404s otherwise), null when no link can be built.
     *
     * @return class-string|null
     */
    private function resolveCollectionTarget(object $entity, string $property): ?string
    {
        if ($this->em === null || $this->entityDiscovery === null) {
            return null;
        }

        $entityClass = ObjectHelper::getRealClass($entity);

        // Data source rows need not be Doctrine entities
        if ($this->em->getMetadataFactory()->isTransient($entityClass)) {
            return null;
        }

        $metadata = $this->em->getClassMetadata($entityClass);

        if (!$metadata->isCollectionValuedAssociation($property)) {
            return null;
        }

        /** @var class-string $targetClass */
        $targetClass = $metadata->getAssociationTargetClass($property);

        return $this->entityDiscovery->isAdminEntity($targetClass) && $this->entityDiscovery->isAdminEntity($entityClass)
            ? $targetClass
            : null;
    }

    private function getIndexRoute(string $targetClass, string $targetShortName, bool $checkAccess): ?string
    {
        $route = $this->adminRouteRuntime->getRoute($targetClass, 'index');

        if ($route === null || ($checkAccess && !$this->adminRouteRuntime->isActionAccessible($targetShortName, 'index'))) {
            return null;
        }

        return $route;
    }

    private function tryShowUrl(
        string $entityClass,
        string $shortName,
        string $entitySlug,
        mixed $entityId,
        bool $checkAccess,
    ): ?string {
        if ($checkAccess && !$this->adminRouteRuntime->isActionAccessible($shortName, 'show')) {
            return null;
        }

        $showRoute = $this->adminRouteRuntime->getRoute($entityClass, 'show');
        if ($showRoute === null || $entityId === null) {
            return null;
        }

        return $this->router->generate($showRoute, [
            'entitySlug' => $entitySlug,
            'id'         => $entityId,
        ]);
    }

    private function tryIndexUrl(
        string $entityClass,
        string $shortName,
        string $entitySlug,
        mixed $entityId,
        bool $checkAccess,
    ): ?string {
        if ($checkAccess && !$this->adminRouteRuntime->isActionAccessible($shortName, 'index')) {
            return null;
        }

        $indexRoute = $this->adminRouteRuntime->getRoute($entityClass, 'index');
        if ($indexRoute === null) {
            return null;
        }

        $parameters = ['entitySlug' => $entitySlug];
        if ($entityId !== null) {
            $parameters['columnFilters'] = [
                'id' => is_scalar($entityId) ? (string) $entityId : '',
            ];
        }

        return $this->router->generate($indexRoute, $parameters);
    }
}
