<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Kachnitel\AdminBundle\Security\AdminEntityVoter;

/**
 * Optional capability for data sources with their own access rules.
 *
 * Keys are AdminEntityVoter::ADMIN_* constants. A role replaces
 * `kachnitel_admin.required_role` for that action, `false` disables it for everyone,
 * and unlisted actions use the entity's `#[Admin(permissions:)]` when the identifier
 * is an entity short name, otherwise the global role.
 */
interface PermissionAwareDataSourceInterface
{
    /**
     * @return array<AdminEntityVoter::ADMIN_*, string|false>
     */
    public function getPermissions(): array;
}
