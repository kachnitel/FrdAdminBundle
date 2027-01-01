<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\FlatColumnGroupsTrait;
use Kachnitel\DataSourceContracts\PaginatedResult;

/** Minimal single-item data source; extend to add optional capabilities. */
abstract class StubDataSource implements DataSourceInterface
{
    use FlatColumnGroupsTrait;

    public function getLabel(): string { return 'Label of ' . $this->getIdentifier(); }

    public function getIcon(): ?string { return null; }

    public function getColumns(): array { return ['id' => ColumnMetadata::create('id', 'ID', 'integer')]; }

    public function getFilters(): array { return []; }

    public function getDefaultSortBy(): string { return 'id'; }

    public function getDefaultSortDirection(): string { return 'ASC'; }

    public function getDefaultItemsPerPage(): int { return 20; }

    public function query(string $search, array $filters, string $sortBy, string $sortDirection, int $page, int $itemsPerPage): PaginatedResult
    {
        return new PaginatedResult(items: [(object) ['id' => 1]], totalItems: 1, currentPage: 1, itemsPerPage: $itemsPerPage);
    }

    public function find(string|int $id): ?object { return (object) ['id' => 1]; }

    public function supportsAction(string $action): bool { return in_array($action, ['index', 'show'], true); }

    public function getIdField(): string { return 'id'; }

    public function getItemId(object $item): int { return 1; }

    public function getItemValue(object $item, string $field): mixed { return 1; }
}
