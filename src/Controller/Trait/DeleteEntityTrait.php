<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Controller\Trait;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides safe entity deletion with foreign key constraint handling and CSRF protection.
 *
 * Requires the using class to provide a `$translator` (AdminTranslator) property.
 */
trait DeleteEntityTrait
{
    protected function doDelete(
        Request $request,
        object $entity,
        EntityManagerInterface $em,
        Response $successResponse
    ): Response {
        $this->validateCsrfEntityRequest($request, $entity);
        $shortName = (new \ReflectionClass($entity))->getShortName();
        $entityId = method_exists($entity, 'getId') ? $entity->getId() : null;
        $entityIdLabel = is_int($entityId) || is_string($entityId) ? (string) $entityId : '?';

        try {
            $em->remove($entity);
            $em->flush();
            $this->addFlash('success', $this->translator->trans('%entity% #%id% deleted.', ['%entity%' => $shortName, '%id%' => $entityIdLabel]));
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', $this->translator->trans('Cannot delete %entity% because it is in use.', ['%entity%' => $shortName]));

            if ($request->headers->get('referer')) {
                return $this->redirect($request->headers->get('referer'));
            }
        }

        return $successResponse;
    }

    /**
     * @throws \InvalidArgumentException if CSRF token is invalid
     */
    protected function validateCsrfEntityRequest(Request $request, object $entity): void
    {
        $entityId = method_exists($entity, 'getId') ? $entity->getId() : null;
        $route = $request->attributes->get('_route');
        $routeName = is_string($route) ? $route : '';
        $entityIdLabel = is_int($entityId) || is_string($entityId) ? (string) $entityId : '?';
        $csrfKey = $routeName . '-' . $entityIdLabel;
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid($csrfKey, is_string($token) ? $token : null)) {
            throw new \InvalidArgumentException('Invalid CSRF token ' . $csrfKey);
        }
    }

    // Abstract methods that must be implemented by the controller
    abstract protected function addFlash(string $type, mixed $message): void;
    abstract protected function redirect(string $url, int $status = 302): RedirectResponse;
    abstract protected function isCsrfTokenValid(string $id, ?string $token): bool;
}
