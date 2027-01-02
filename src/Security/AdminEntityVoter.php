<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Security;

use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\DataSource\PermissionAwareDataSourceInterface;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\UnusedFormalParameter;

/**
 * Security voter for admin entity access control.
 *
 * Supports attributes: ADMIN_INDEX, ADMIN_SHOW, ADMIN_NEW, ADMIN_EDIT, ADMIN_ARCHIVE, ADMIN_DELETE
 * Subject must be the entity short name (e.g., 'Product') or a data source identifier
 *
 * Permission resolution order:
 * 0. PermissionAwareDataSourceInterface::getPermissions(), for the actions it lists
 * 1. Entity-specific permission from #[Admin(permissions: ['action' => 'ROLE_X'])]
 * 2. Global required_role configuration (default: 'ROLE_ADMIN')
 * 3. If required_role is null, grants access (authentication disabled)
 *
 * Usage in controllers:
 *   #[IsGranted('ADMIN_INDEX', subject: 'entityName')]
 *   #[IsGranted('ADMIN_ARCHIVE', subject: 'entityName')]
 *
 * @extends Voter<string, string>
 */
class AdminEntityVoter extends Voter
{
    public const ADMIN_INDEX = 'ADMIN_INDEX';
    public const ADMIN_SHOW = 'ADMIN_SHOW';
    public const ADMIN_NEW = 'ADMIN_NEW';
    public const ADMIN_EDIT = 'ADMIN_EDIT';
    public const ADMIN_ARCHIVE = 'ADMIN_ARCHIVE';
    public const ADMIN_DELETE = 'ADMIN_DELETE';

    /**
     * Map voter attributes to Admin attribute action names.
     */
    private const ACTION_MAP = [
        self::ADMIN_INDEX   => 'index',
        self::ADMIN_SHOW    => 'show',
        self::ADMIN_NEW     => 'new',
        self::ADMIN_EDIT    => 'edit',
        self::ADMIN_ARCHIVE => 'archive',
        self::ADMIN_DELETE  => 'delete',
    ];

    public static function actionFor(string $attribute): string
    {
        return self::ACTION_MAP[$attribute] ?? throw new \InvalidArgumentException(sprintf('Unknown admin voter attribute "%s".', $attribute));
    }

    public function __construct(
        private readonly EntityDiscoveryService $entityDiscovery,
        private readonly ?string $defaultRequiredRole,
        private readonly string $entityNamespace,
        private readonly AccessDecisionManagerInterface $decisionManager,
        private readonly DataSourceRegistry $dataSourceRegistry
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return isset(self::ACTION_MAP[$attribute]) && is_string($subject);
    }

    #[SuppressWarnings(UnusedFormalParameter::class)]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $action = self::actionFor($attribute);

        $dataSource = $this->dataSourceRegistry->get($subject);

        $permissions = $dataSource instanceof PermissionAwareDataSourceInterface
            ? $this->getDataSourcePermissions($dataSource)
            : [];

        // A source may override an entity, so what it does not list keeps the entity rules.
        $requiredRole = $permissions[$attribute] ?? $this->getRequiredRole($subject, $action);

        if ($requiredRole === false) {
            return false;
        }

        if ($requiredRole === null) {
            return true;
        }

        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            return false;
        }

        return $this->hasRole($token, $requiredRole);
    }

    /**
     * A mistyped key would otherwise fall back to the global role without any sign.
     *
     * @return array<string, string|false>
     */
    private function getDataSourcePermissions(PermissionAwareDataSourceInterface $dataSource): array
    {
        $permissions = $dataSource->getPermissions();
        $unknown = array_diff_key($permissions, self::ACTION_MAP);

        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown permission key(s) "%s" in %s::getPermissions(), use the AdminEntityVoter::ADMIN_* constants.',
                implode('", "', array_keys($unknown)),
                $dataSource::class,
            ));
        }

        return $permissions;
    }

    /**
     * Get the required role for a specific entity action.
     *
     * @param string $entityName Entity short name (e.g., 'Product')
     * @param string $action Action name ('index', 'show', 'new', 'edit', 'archive', 'delete')
     * @return string|false|null Required role, false if disabled, null if authentication disabled
     */
    private function getRequiredRole(string $entityName, string $action): string|false|null
    {
        $entityClass = $this->entityDiscovery->resolveEntityClass($entityName, $this->entityNamespace);
        $adminAttr = $entityClass !== null ? $this->entityDiscovery->getAdminAttribute($entityClass) : null;

        if ($adminAttr?->isActionDisabled($action)) {
            return false;
        }

        return $adminAttr?->getPermissionForAction($action) ?? $this->defaultRequiredRole;
    }

    private function hasRole(TokenInterface $token, string $role): bool
    {
        return $this->decisionManager->decide($token, [$role]);
    }
}
