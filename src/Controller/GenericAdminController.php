<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Archive\ArchiveEntityService;
use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Service\AdminTemplateResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\AdminBundle\Utils\CollectionScopeParameter;
use Symfony\Component\Form\FormRegistryInterface;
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
 */
#[SuppressWarnings(CouplingBetweenObjects::class)]
class GenericAdminController extends AbstractAdminController
{
    public function __construct(
        EntityManagerInterface $em,
        private readonly EntityDiscoveryService $entityDiscovery,
        private readonly string $entityNamespace,
        private readonly string $formNamespace,
        private readonly string $formSuffix,
        private readonly FormRegistryInterface $formRegistry,
        ObjectAuthorizationChecker $objectAuthChecker,
        private readonly AdminTemplateResolver $templateResolver,
        private readonly string $routePrefix = 'app_admin_entity',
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
        return $this->routePrefix;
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
        // 1. Explicit formType on the #[Admin] attribute
        $entityClass = $this->entityDiscovery->resolveEntityClass($class, $this->entityNamespace);
        if ($entityClass !== null) {
            $adminAttr = $this->entityDiscovery->getAdminAttribute($entityClass);
            if ($adminAttr?->getFormType() !== null) {
                return $adminAttr->getFormType();
            }
        }

        // 2. Hand-written FormType in the configured namespace
        $customType = parent::getFormType($class);
        if ($this->formRegistry->hasType($customType)) {
            return $customType;
        }

        // 3. DynamicEntityFormType — auto-generated fallback for Doctrine entities
        if ($entityClass !== null) {
            return DynamicEntityFormType::class;
        }

        // Non-Doctrine data source — return the custom type string as-is.
        // AdminEntityForm will surface a clear error if the type is not registered.
        return $customType;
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
        $raw = $request->query->all()[CollectionScopeParameter::QUERY_KEY] ?? null;
        if ($raw === null || $raw === '') {
            return [];
        }

        try {
            if (!is_string($raw)) {
                throw new \InvalidArgumentException('Collection scope must be a string.');
            }
            $decoded = CollectionScopeParameter::decode($raw);
        } catch (\InvalidArgumentException) {
            throw $this->createNotFoundException('Invalid collection scope.');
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

    #[Route('/admin/{entitySlug}/{id}', name: 'app_admin_entity_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(string $entitySlug, int $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_SHOW, $entityName);

        return $this->doShow($entityName, $id);
    }

    #[Route('/admin/{entitySlug}/{id}/edit', name: 'app_admin_entity_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(string $entitySlug, int $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_EDIT, $entityName);

        return $this->doEdit($entityName, $id);
    }

    // ── Archive / Unarchive ────────────────────────────────────────────────────

    #[Route('/admin/{entitySlug}/{id}/archive', name: 'app_admin_entity_archive', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function archive(
        Request $request,
        string $entitySlug,
        int $id,
        ArchiveService $archiveService,
        ArchiveEntityService $archiveEntityService,
    ): Response {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_ARCHIVE, $entityName);

        $entity = $this->getRepository($entityName)->find($id);
        if (!$entity) {
            throw $this->createNotFoundException('No ' . $entityName . ' found for id ' . $id);
        }

        $this->validateArchiveCsrf($request, 'archive', $id);

        $this->objectAuthChecker->denyAccessUnlessGranted(AdminEntityVoter::ADMIN_ARCHIVE, $entity);

        $entityClassName = $this->entityNamespace . $entityName;
        if (!class_exists($entityClassName)) {
            throw new NotFoundHttpException('Entity class not found: ' . $entityClassName);
        }

        /** @var class-string $entityClass */
        $entityClass = $entityClassName;
        $config = $archiveService->resolveConfig($entityClass);

        if ($config === null) {
            throw new NotFoundHttpException('Archive is not configured for ' . $entityName);
        }

        $archiveEntityService->archive($entity, $config);

        $this->addFlash('success', $entityName . ' #' . $id . ' archived.');

        return $this->redirectToRefererOrIndex($request, $entitySlug);
    }

    #[Route('/admin/{entitySlug}/{id}/unarchive', name: 'app_admin_entity_unarchive', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function unarchive(
        Request $request,
        string $entitySlug,
        int $id,
        ArchiveService $archiveService,
        ArchiveEntityService $archiveEntityService,
    ): Response {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_ARCHIVE, $entityName);

        $entity = $this->getRepository($entityName)->find($id);
        if (!$entity) {
            throw $this->createNotFoundException('No ' . $entityName . ' found for id ' . $id);
        }

        $this->validateArchiveCsrf($request, 'unarchive', $id);

        $this->objectAuthChecker->denyAccessUnlessGranted(AdminEntityVoter::ADMIN_ARCHIVE, $entity);

        $entityClassName = $this->entityNamespace . $entityName;
        if (!class_exists($entityClassName)) {
            throw new NotFoundHttpException('Entity class not found: ' . $entityClassName);
        }

        /** @var class-string $entityClass */
        $entityClass = $entityClassName;
        $config = $archiveService->resolveConfig($entityClass);

        if ($config === null) {
            throw new NotFoundHttpException('Archive is not configured for ' . $entityName);
        }

        $archiveEntityService->unarchive($entity, $config);

        $this->addFlash('success', $entityName . ' #' . $id . ' unarchived.');

        return $this->redirectToRefererOrIndex($request, $entitySlug);
    }

    // ── Delete ─────────────────────────────────────────────────────────────────

    #[Route('/admin/{entitySlug}/{id}', name: 'app_admin_entity_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, string $entitySlug, int $id): Response
    {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_DELETE, $entityName);

        return $this->doDeleteEntity($entityName, $id, $request);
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

        if ($adminAttr?->getFormComponent() !== null) {
            return $adminAttr->getFormComponent();
        }

        return 'K:Admin:EntityForm';
    }

    private function validateArchiveCsrf(Request $request, string $actionName, int $entityId): void
    {
        $csrfKey = $actionName . '_' . $entityId;
        $token   = $request->request->get('_token');
        if (!$this->isCsrfTokenValid($csrfKey, is_string($token) ? $token : null)) {
            throw new \InvalidArgumentException('Invalid CSRF token for ' . $csrfKey);
        }
    }

    private function redirectToRefererOrIndex(Request $request, string $entitySlug): Response
    {
        $referer = $request->headers->get('referer');
        if ($referer) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_admin_entity_index', ['entitySlug' => $entitySlug]);
    }
}
