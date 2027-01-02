<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Controller\Trait;

use Kachnitel\AdminBundle\Utils\EntityId;
use Kachnitel\AdminBundle\Archive\ArchiveConfig;
use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Shared flow of the archive / unarchive routes.
 *
 * Extracted from GenericAdminController, which keeps the routes and delegates here.
 * Expects the host to provide resolveEntityName(), checkEntityPermission(),
 * getEntityNamespace(), getRepository() and $objectAuthChecker.
 *
 * @internal
 */
trait ArchiveActionTrait
{
    abstract private function resolveEntityName(string $slug): string;

    abstract private function checkEntityPermission(string $attribute, string $entityName): void;

    /**
     * Shared body of archive() / unarchive(). The ORDER of steps is a security property
     * and must not change:
     *
     *   1. class-level permission     (before touching the database)
     *   2. load entity, 404 if absent
     *   3. CSRF                       (before object-level auth, so an invalid token always
     *                                  yields the same error whatever the user's access to
     *                                  this row — see docs/OBJECT_AUTHORIZATION.md)
     *   4. object-level authorization
     *   5. archive config, 404 if the entity has none
     *   6. mutate, flash, redirect
     *
     * @param \Closure(object, ArchiveConfig): void $mutate
     */
    private function handleArchiveAction(
        string $action,
        string $pastTense,
        Request $request,
        string $entitySlug,
        int|string $id,
        ArchiveService $archiveService,
        \Closure $mutate,
    ): Response {
        $entityName = $this->resolveEntityName($entitySlug);
        $this->checkEntityPermission(AdminEntityVoter::ADMIN_ARCHIVE, $entityName);

        $repository = $this->getRepository($entityName);
        $lookupId = EntityId::coerce($this->em->getClassMetadata($repository->getClassName()), $id);
        $entity = $lookupId === null ? null : $repository->find($lookupId);
        if (!$entity) {
            throw $this->createNotFoundException('No ' . $entityName . ' found for id ' . $id);
        }

        $this->validateArchiveCsrf($request, $action, $id);

        $this->objectAuthChecker->denyAccessUnlessGranted(AdminEntityVoter::ADMIN_ARCHIVE, $entity);

        $entityClassName = $this->getEntityNamespace() . $entityName;
        if (!class_exists($entityClassName)) {
            throw new NotFoundHttpException('Entity class not found: ' . $entityClassName);
        }

        /** @var class-string $entityClass */
        $entityClass = $entityClassName;
        $config = $archiveService->resolveConfig($entityClass);

        if ($config === null) {
            throw new NotFoundHttpException('Archive is not configured for ' . $entityName);
        }

        $mutate($entity, $config);

        $this->addFlash('success', $entityName . ' #' . $id . ' ' . $pastTense . '.');

        return $this->redirectToRefererOrIndex($request, $entitySlug);
    }

    private function validateArchiveCsrf(Request $request, string $actionName, int|string $entityId): void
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
