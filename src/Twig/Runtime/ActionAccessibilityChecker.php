<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Runtime;

use Kachnitel\AdminBundle\Service\AdminFormTypeResolver;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Symfony\Component\Form\FormRegistryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Determines whether a given admin action is accessible for an entity.
 *
 * Checks:
 *  1. Route existence (delegated to AdminRouteRuntime)
 *  2. Voter-based permission via AuthorizationCheckerInterface
 *  3. Form availability for new/edit actions:
 *     - Satisfied by a registered hand-written Symfony FormType, OR
 *     - Satisfied by DynamicEntityFormType (available for any resolvable Doctrine entity)
 *
 * @internal
 */
final class ActionAccessibilityChecker
{
    /**
     * Maps action names to AdminEntityVoter attribute constants.
     */
    private const VOTER_MAP = [
        'index'     => AdminEntityVoter::ADMIN_INDEX,
        'show'      => AdminEntityVoter::ADMIN_SHOW,
        'new'       => AdminEntityVoter::ADMIN_NEW,
        'edit'      => AdminEntityVoter::ADMIN_EDIT,
        'archive'   => AdminEntityVoter::ADMIN_ARCHIVE,
        'unarchive' => AdminEntityVoter::ADMIN_ARCHIVE,
        'delete'    => AdminEntityVoter::ADMIN_DELETE,
    ];

    public function __construct(
        private readonly ?AuthorizationCheckerInterface $authChecker,
        private readonly ?EntityDiscoveryService $entityDiscovery,
        private readonly ?FormRegistryInterface $formRegistry,
        private readonly ?AdminFormTypeResolver $formTypeResolver = null,
    ) {}

    /**
     * Check if a user can perform an action on an entity type.
     *
     * @param string $entityShortName Entity short name (e.g., 'Product')
     * @param string $action          Action name
     * @param bool   $routeExists     Whether the route for this action exists
     */
    public function isActionAccessible(string $entityShortName, string $action, bool $routeExists): bool
    {
        if (!$routeExists) {
            return false;
        }

        if (!$this->isGrantedForAction($entityShortName, $action)) {
            return false;
        }
        return !in_array($action, ['new', 'edit'], true) || $this->hasForm($entityShortName);
    }

    private function isGrantedForAction(string $entityShortName, string $action): bool
    {
        if ($this->authChecker === null) {
            return true;
        }

        $voterAttribute = self::VOTER_MAP[$action] ?? null;

        if ($voterAttribute === null) {
            return true;
        }

        return $this->authChecker->isGranted($voterAttribute, $entityShortName);
    }

    /**
     * Whether a form is available for this entity.
     *
     * Returns true when any of the following is true:
     *   - A hand-written Symfony FormType is registered in the form registry
     *   - DynamicEntityFormType is registered AND the entity class resolves
     *     (i.e. it is a known Doctrine entity) — DynamicEntityFormType works for
     *     any Doctrine entity without configuration
     */
    private function hasForm(string $entityShortName): bool
    {
        if ($this->formRegistry === null || $this->entityDiscovery === null) {
            return true;
        }

        if ($this->formTypeResolver === null) {
            return false;
        }

        try {
            return $this->formTypeResolver->isAvailable($entityShortName);
        } catch (\Exception) {
            return false;
        }
    }
}
