<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Kachnitel\AdminBundle\DataSource\PermissionAwareDataSourceInterface;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;

class RestrictedDataSource extends StubDataSource implements PermissionAwareDataSourceInterface
{
    public function getIdentifier(): string { return 'restricted'; }

    public function getPermissions(): array
    {
        return [AdminEntityVoter::ADMIN_INDEX => 'ROLE_TEST_VIEW', AdminEntityVoter::ADMIN_SHOW => false];
    }
}
