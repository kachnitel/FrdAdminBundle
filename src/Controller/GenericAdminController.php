<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Controller;

use Kachnitel\AdminBundle\Utils\EntityId;
use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Archive\ArchiveConfig;
use Kachnitel\AdminBundle\Archive\ArchiveEntityService;
use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\AdminBundle\Controller\Trait\ArchiveActionTrait;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\AdminFormTypeResolver;
use Kachnitel\AdminBundle\Service\AdminTemplateResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\AdminBundle\Utils\CollectionScopeParameter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\CouplingBetweenObjects;

/**
 * Generic Admin Controller with auto-discovery via #[Admin] attribute.
 *
 * This controller provides a zero-code admin interface for entities.
 *
 * Mark entities with #[Admin] attribute for auto-discovery:
 *     #[Admin(label: 'Products', icon: 'inventory')]
 *     class Product {}
 *
 * URLs are automatically kebab-cased: /admin/work-station
 *
 * ## Form type resolution (getFormType priority)
 *
 *   1. #[Admin(formType: ...)]  — explicit override on the entity attribute
 *   2. App\Form\{Class}FormType — hand-written Symfony FormType (if registered)
 *   3. DynamicEntityFormType   — auto-generated from Doctrine metadata (fallback)
 *
 * ## Page template resolution (AdminTemplateResolver)
 *
 *   1. #[Admin(templates: ['show' => '...'])]
 *   2. @KachnitelAdmin/admin/{FQCN}/views/{index|show|edit|new}.html.twig
 *   3. Bundle default
 *
 * Permissions are checked using the AdminEntityVoter which respects:
 * 1. Entity-specific permissions from #[Admin(permissions: [...])]
 * 2. Global required_role configuration (fallback)
 *
 * @internal
 */
#[SuppressWarnings(CouplingBetweenObjects::class)]
class GenericAdminController extends AbstractAdminController
{
    use ArchiveActionTrait;

    public function __construct(
        EntityManagerInterface $em,
        private readonly EntityDiscoveryService $entityDiscovery,
        private readonly string $entityNamespace,
        private readonly string $formNamespace,
        private readonly string $formSuffix,
        private readonly AdminFormTypeResolver $resolver,
        ObjectAuthorizationChecker $objectAuthChecker,
        private readonly AdminTemplateResolver $templateResolver,
        private readonly ?string $requiredRole = 'ROLE_ADMIN',
    ) {
        parent::__construct($em, $objectAuthChecker);
    }

    /**
     * @return array<string>
     */
    protected function getSupportedEntities(): array
    {
        return $this->entityDiscovery->getAdminEntityShortNames();
    }

    protected function getRoutePrefix(): string
    {
        return 'app_admin_entity';
    }

    protected function getEntityNamespace(): string
    {
        return $this->entityNamespace;
    }

    protected function getFormNamespace(): string
    {
        return $this->formNamespace;
    }

    protected function getFormSuffix(): string
    {
        return $this->formSuffix;
    }

    // ── Page templates ─────────────────────────────────────────────────────────

    /**
     * Template for the live (EntityList-based) index page. Distinct from
     * getIndexTemplate(), which keeps pointing at the legacy static index.
     */
    protected function getIndexLiveTemplate(string $class): string
    {
        return $this->templateResolver->resolveForEntity(
            $this->entityNamespace . $class,
            AdminTemplateResolver::ACTION_INDEX,
        );
    }

    protected function getShowTemplate(string $class): string
    {
        return $this->templateResolver->resolveForEntity(
            $this->entityNamespace . $class,
            AdminTemplateResolver::ACTION_SHOW,
        );
    }

    protected function getEditTemplate(string $class): string
    {
        return $this->templateResolver->resolveForEntity(
            $this->entityNamespace . $class,
            AdminTemplateResolver::ACTION_EDIT,
        );
    }

    protected function getNewTemplate(string $class): string
    {
        return $this->templateResolver->resolveForEntity(
            $this->entityNamespace . $class,
            AdminTemplateResolver::ACTION_NEW,
        );
    }

    /**
     * Resolve the Symfony FormType class to use for new/edit pages.
     *
     * Priority:
     *   1. #[Admin(formType: '...')] explicit override
     *   2. Hand-written App\Form\{Class}FormType (if registered in the form registry)
     *   3. DynamicEntityFormType — auto-generated from Doctrine metadata
     *
     * Falling back to DynamicEntityFormType means every Doctrine entity is
     * editable without requiring a hand-written FormType.
     */
    protected function getFormType(string $class): string
    {
        return $this->resolver->resolve($class);
    }

    #[Route('/admin/{entitySlug}', name: 'app_admin_entity_index', methods: ['GET'])]
    public function index(Request $request, string $entitySlug): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_INDEX, $entityName);

        return $this->render($this->getIndexLiveTemplate($entityName), [
            'entityClass'      => $this->entityNamespace . $entityName,
            'entityShortClass' => $entityName,
            'entityLabel'      => $this->getAdminEntityLabel($entityName),
            'scope'            => $this->resolveCollectionScope($request),
        ]);
    }

    /**
     * Translate `?collection=Owner:id:property` into the EntityList `scope` prop.
     *
     * Only shape and owner class are resolved here; authorization (admin owner, ADMIN_SHOW,
     * column permission, object-level) happens in CollectionScopeResolver on every query.
     *
     * @return array<string, string>
     */
    private function resolveCollectionScope(Request $request): array
    {
        try {
            $decoded = CollectionScopeParameter::fromQuery($request->query->all());
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Invalid collection scope.');
        }

        if ($decoded === null) {
            return [];
        }

        $ownerClass = $this->entityDiscovery->resolveEntityClass($decoded['ownerShortName'], $this->entityNamespace);
        if ($ownerClass === null) {
            throw $this->createNotFoundException('Unknown collection scope owner.');
        }

        return ['ownerClass' => $ownerClass, 'ownerId' => $decoded['ownerId'], 'property' => $decoded['property']];
    }

    #[Route('/admin/{entitySlug}/new', name: 'app_admin_entity_new', methods: ['GET', 'POST'])]
    public function new(string $entitySlug): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_NEW, $entityName);

        return $this->doNew($entityName);
    }

    #[Route('/admin/{entitySlug}/{id}', name: 'app_admin_entity_show', requirements: ['id' => EntityId::ROUTE_REQUIREMENT], methods: ['GET'])]
    public function show(string $entitySlug, int|string $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_SHOW, $entityName);

        return $this->doShow($entityName, EntityId::fromRequest($id));
    }

    #[Route('/admin/{entitySlug}/{id}/edit', name: 'app_admin_entity_edit', requirements: ['id' => EntityId::ROUTE_REQUIREMENT], methods: ['GET', 'POST'])]
    public function edit(string $entitySlug, int|string $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_EDIT, $entityName);

        return $this->doEdit($entityName, EntityId::fromRequest($id));
    }

    // ── Archive / Unarchive ────────────────────────────────────────────────────

    #[Route('/admin/{entitySlug}/{id}/archive', name: 'app_admin_entity_archive', requirements: ['id' => EntityId::ROUTE_REQUIREMENT], methods: ['POST'])]
    public function archive(
        Request $request,
        string $entitySlug,
        int|string $id,
        ArchiveService $archiveService,
        ArchiveEntityService $archiveEntityService,
    ): Response {
        return $this->handleArchiveAction(
            'archive',
            'archived',
            $request,
            $entitySlug,
            EntityId::fromRequest($id),
            $archiveService,
            static fn (object $entity, ArchiveConfig $config) => $archiveEntityService->archive($entity, $config),
        );
    }

    #[Route('/admin/{entitySlug}/{id}/unarchive', name: 'app_admin_entity_unarchive', requirements: ['id' => EntityId::ROUTE_REQUIREMENT], methods: ['POST'])]
    public function unarchive(
        Request $request,
        string $entitySlug,
        int|string $id,
        ArchiveService $archiveService,
        ArchiveEntityService $archiveEntityService,
    ): Response {
        return $this->handleArchiveAction(
            'unarchive',
            'unarchived',
            $request,
            $entitySlug,
            EntityId::fromRequest($id),
            $archiveService,
            static fn (object $entity, ArchiveConfig $config) => $archiveEntityService->unarchive($entity, $config),
        );
    }

    // ── Delete ─────────────────────────────────────────────────────────────────

    #[Route('/admin/{entitySlug}/{id}', name: 'app_admin_entity_delete', requirements: ['id' => EntityId::ROUTE_REQUIREMENT], methods: ['POST'])]
    public function delete(Request $request, string $entitySlug, int|string $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_DELETE, $entityName);

        return $this->doDeleteEntity($entityName, EntityId::fromRequest($id), $request);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function checkEntityPermission(string $attribute, string $entityName): void
    {
        $entityClass = $this->entityDiscovery->resolveEntityClass($entityName, $this->entityNamespace);
        $admin = $entityClass !== null ? $this->entityDiscovery->getAdminAttribute($entityClass) : null;

        if ($admin?->isActionDisabled(AdminEntityVoter::actionFor($attribute))) {
            throw $this->createAccessDeniedException(sprintf('%s is disabled for %s.', $attribute, $entityName));
        }

        if ($this->requiredRole !== null) {
            $this->denyAccessUnlessGranted($attribute, $entityName);
        }
    }

    private function resolveEntityName(string $slug): string
    {
        $entityName = implode('', array_map(
            fn ($part): string => ucfirst($part),
            explode('-', $slug)
        ));

        if (!in_array($entityName, $this->getSupportedEntities())) {
            throw new NotFoundHttpException(sprintf('Entity "%s" is not supported.', $entityName));
        }

        return $entityName;
    }

    /**
     * Resolve the LiveComponent name for the form.
     *
     * Priority:
     *   1. #[Admin(formComponent: '...')] — explicit override on the entity
     *   2. K:Admin:EntityForm — handles all other cases via getFormType()
     *      (hand-written FormType or DynamicEntityFormType fallback)
     */
    protected function getFormComponentName(string $class): string
    {
        $entityClass = $this->entityDiscovery->resolveEntityClass($class, $this->entityNamespace);
        $adminAttr   = $entityClass ? $this->entityDiscovery->getAdminAttribute($entityClass) : null;

        return $adminAttr?->getFormComponent() ?? 'K:Admin:EntityForm';
    }
}
