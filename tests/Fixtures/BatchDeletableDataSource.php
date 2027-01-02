<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
use Kachnitel\AdminBundle\DataSource\BatchDeleteActionTrait;
use Kachnitel\AdminBundle\ValueObject\BatchAction;

/** In-memory source with the default delete action and one of its own. Row 2 is always refused. */
final class BatchDeletableDataSource extends StubDataSource implements BatchActionDataSourceInterface
{
    use BatchDeleteActionTrait {
        getBatchActions as private deleteActions;
    }

    /** @var list<array{string, list<int|string>}> */
    public static array $calls = [];

    public function getIdentifier(): string
    {
        return 'batch-deletable';
    }

    public function supportsAction(string $action): bool
    {
        return $action === 'batch_delete' || parent::supportsAction($action);
    }

    public function find(string|int $id): ?object
    {
        return (int) $id <= 3 ? (object) ['id' => (int) $id] : null;
    }

    public function getBatchActions(): array
    {
        return [...$this->deleteActions(), new BatchAction(
            name: 'sync',
            label: 'Sync Selected',
            confirmMessage: 'Sync %count% items?',
        )];
    }

    public function executeBatchAction(string $name, array $items): array
    {
        $ids = array_keys($items);
        self::$calls[] = [$name, $ids];

        return array_values(array_filter($ids, static fn (int|string $id): bool => (int) $id !== 2));
    }
}
