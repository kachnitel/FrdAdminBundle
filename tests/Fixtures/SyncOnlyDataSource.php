<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
use Kachnitel\AdminBundle\ValueObject\BatchAction;

/** Has a batch action of its own, but no delete, despite claiming the old flag. */
final class SyncOnlyDataSource extends StubDataSource implements BatchActionDataSourceInterface
{
    public function getIdentifier(): string
    {
        return 'sync-only';
    }

    public function supportsAction(string $action): bool
    {
        return $action === 'batch_delete' || parent::supportsAction($action);
    }

    public function getBatchActions(): array
    {
        return [new BatchAction(name: 'sync', label: 'Sync Selected')];
    }

    public function executeBatchAction(string $name, array $items): array
    {
        return array_keys($items);
    }
}
