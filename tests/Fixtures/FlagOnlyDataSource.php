<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

/** Claims batch delete but cannot execute it. */
final class FlagOnlyDataSource extends StubDataSource
{
    public function getIdentifier(): string
    {
        return 'flag-only';
    }

    public function supportsAction(string $action): bool
    {
        return $action === 'batch_delete' || parent::supportsAction($action);
    }
}
