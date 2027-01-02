# DataSource Abstraction Guide

Display data from any source (APIs, audit logs, external databases) in the admin interface.

## Table of Contents

- [Quick Start](#quick-start)
- [Restricting Rows with `repositoryMethod`](#restricting-rows-with-repositorymethod)
- [When to Use DataSources](#when-to-use-datasources)
- [Creating a Custom Data Source](#creating-a-custom-data-source)
- [Permissions and Dashboard Visibility](#permissions-and-dashboard-visibility)
- [Value Objects](#value-objects)
- [Using in Templates](#using-in-templates)
- [DataSource Providers](#datasource-providers)
- [Debugging](#debugging)
- [API Reference](#api-reference)

## Quick Start

**Doctrine entities work automatically** - just add `#[Admin]`:

```php
#[Admin(label: 'Products')]
class Product { }  // Automatically discoverable as data source 'Product'
```

```twig
<twig:K:Admin:EntityList entityClass="App\Entity\Product" entityShortClass="Product" />
```

Doctrine entities are also registered under `dataSourceId` (the same value as `entityShortClass`) — and `/admin/data/{dataSourceId}` redirects them to their entity routes, so entity permissions and object authorization apply. When embedding the component in your own templates with Doctrine entities, pass `entityClass`/`entityShortClass` instead: archive toggling, inline editing, the batch-actions permission gate, and `#[ColumnPermission]` all key off `entityClass` being set and are silently skipped without it.

**For custom data sources**, implement `DataSourceInterface`:

```php
use Kachnitel\DataSourceContracts\DataSourceInterface;

class ApiProductDataSource implements DataSourceInterface
{
    public function getIdentifier(): string { return 'api-products'; }
    public function getLabel(): string { return 'API Products'; }
    // ... other required methods
}
```

```twig
<twig:K:Admin:EntityList dataSourceId="api-products" />
```

Data sources are **auto-discovered** — just implement the interface and register as a service.

The identifier must not be the short name of an `#[Admin]` entity (`Product` above). A custom or provided source cannot replace an entity's list, and the registry throws a `LogicException` on such a clash. To show the same rows differently, give the source its own identifier, such as `product-catalog`.

Always list a custom or provided source with `dataSourceId`. Passing its identifier as `entityShortClass` throws a `LogicException`, even if the entity of that name has no `#[Admin]` attribute.

## Restricting Rows with `repositoryMethod`

`EntityList` accepts a `repositoryMethod` prop naming a method on the entity's repository. The method returns the **base `QueryBuilder`** (root alias `e`) for the list; the bundle then applies search, column filters, the archive condition, any collection scope and sorting on top of it.

```php
class ProductRepository extends ServiceEntityRepository
{
    public function createVisibleQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.published = true');
    }
}
```

```twig
<twig:K:Admin:EntityList
    entityClass="App\Entity\Product"
    entityShortClass="Product"
    repositoryMethod="createVisibleQueryBuilder"
/>
```

Rules:

- The method takes no arguments and must use the alias `e`.
- Only Doctrine data sources support it. Passing `repositoryMethod` with a custom `dataSourceId` throws a `LogicException`.
- A method that does not exist on the repository throws a `LogicException`. It is never ignored, because it restricts which rows are visible and falling back to the full list would expose them.
- It applies to the list query only. Show, edit and delete actions look entities up by ID and are not restricted by it, so use object-level authorization to protect those.

## When to Use DataSources

| Use Case | Example |
|----------|---------|
| External APIs | Display products from a third-party service |
| Audit logs | Show entity change history |
| Read-only views | Dashboard statistics, reports |
| Non-Doctrine data | Redis, MongoDB, file-based data |

## Creating a Custom Data Source

Implement `DataSourceInterface` with these key methods:

```php
use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\FlatColumnGroupsTrait;
use Kachnitel\DataSourceContracts\PaginatedResult;

class MyDataSource implements DataSourceInterface
{
    use FlatColumnGroupsTrait;

    // Required: unique identifier
    public function getIdentifier(): string { return 'my-data'; }

    // Required: display name
    public function getLabel(): string { return 'My Data'; }

    // Required: column definitions
    public function getColumns(): array
    {
        return [
            'id'   => ColumnMetadata::create('id', 'ID', 'integer'),
            'name' => ColumnMetadata::create('name', 'Name', 'string'),
        ];
    }

    // Required: query data with pagination
    public function query(...): PaginatedResult
    {
        // Fetch your data here
        return new PaginatedResult($items, $total, $page, $itemsPerPage);
    }

    // Required: which actions are supported
    public function supportsAction(string $action): bool
    {
        return in_array($action, ['index', 'show'], true); // Read-only
    }

    // ... other required methods
}
```

<details>
<summary><strong>Full implementation example</strong></summary>

```php
<?php

declare(strict_types=1);

namespace App\DataSource;

use Kachnitel\DataSourceContracts\ColumnMetadata;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\FilterMetadata;
use Kachnitel\DataSourceContracts\FlatColumnGroupsTrait;
use Kachnitel\DataSourceContracts\PaginatedResult;

class ExternalApiDataSource implements DataSourceInterface
{
    use FlatColumnGroupsTrait;

    public function __construct(
        private ApiClientInterface $apiClient,
    ) {}

    public function getIdentifier(): string
    {
        return 'external-api';
    }

    public function getLabel(): string
    {
        return 'External API Data';
    }

    public function getIcon(): ?string
    {
        return 'cloud';
    }

    public function getColumns(): array
    {
        return [
            'id'        => ColumnMetadata::create('id', 'ID', 'integer'),
            'name'      => ColumnMetadata::create('name', 'Name', 'string'),
            'status'    => ColumnMetadata::create('status', 'Status', 'string'),
            'createdAt' => ColumnMetadata::create('createdAt', 'Created', 'datetime'),
        ];
    }

    public function getFilters(): array
    {
        return [
            'name'      => FilterMetadata::text('name', 'Name', 'Search by name...'),
            'status'    => FilterMetadata::enum('status', ['active', 'inactive', 'pending']),
            'createdAt' => FilterMetadata::dateRange('createdAt', 'Created'),
        ];
    }

    public function getDefaultSortBy(): string
    {
        return 'createdAt';
    }

    public function getDefaultSortDirection(): string
    {
        return 'DESC';
    }

    public function getDefaultItemsPerPage(): int
    {
        return 20;
    }

    public function query(
        string $search,
        array $filters,
        string $sortBy,
        string $sortDirection,
        int $page,
        int $itemsPerPage
    ): PaginatedResult {
        $response = $this->apiClient->list([
            'search'    => $search,
            'filters'   => $filters,
            'sort'      => $sortBy,
            'direction' => $sortDirection,
            'page'      => $page,
            'limit'     => $itemsPerPage,
        ]);

        return new PaginatedResult(
            items: $response->items,
            totalItems: $response->total,
            currentPage: $page,
            itemsPerPage: $itemsPerPage,
        );
    }

    public function find(string|int $id): ?object
    {
        return $this->apiClient->get($id);
    }

    public function supportsAction(string $action): bool
    {
        return in_array($action, ['index', 'show'], true);
    }

    public function getIdField(): string
    {
        return 'id';
    }

    public function getItemId(object $item): string|int
    {
        return $item->id;
    }

    public function getItemValue(object $item, string $field): mixed
    {
        return $item->{$field} ?? null;
    }
}
```

</details>

### Service Registration

Data sources are **auto-discovered** when implementing `DataSourceInterface`. The bundle uses Symfony's `#[AutowireIterator]` attribute to automatically collect all implementations:

```yaml
# config/services.yaml
services:
    App\DataSource\:
        resource: '../src/DataSource'
```

That's all you need! Any class implementing `DataSourceInterface` is automatically registered with the `DataSourceRegistry`.

## DataSource Providers

For bundles providing multiple data sources, implement `DataSourceProviderInterface`:

<details>
<summary>Provider implementation example (click to expand)</summary>

```php
<?php

declare(strict_types=1);

namespace App\DataSource;

use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\DataSourceProviderInterface;

class AuditDataSourceProvider implements DataSourceProviderInterface
{
    public function __construct(
        private EntityDiscoveryService $entityDiscovery,
        private AuditReader $auditReader,
    ) {}

    /**
     * @return iterable<DataSourceInterface>
     */
    public function getDataSources(): iterable
    {
        foreach ($this->entityDiscovery->getAdminEntities() as $entityClass) {
            if ($this->auditReader->isAudited($entityClass)) {
                yield new AuditLogDataSource(
                    $entityClass,
                    $this->auditReader
                );
            }
        }
    }
}
```

</details>

Providers are also auto-discovered via `#[AutowireIterator]` — no manual tagging needed.

While `getDataSources()` runs, permission checks such as `isGranted('ADMIN_INDEX', 'Product')` work for `#[Admin]` entities only. A check against any other identifier throws a `LogicException`, because that source may not be loaded yet.

## Permissions and Dashboard Visibility

Both interfaces are optional and independent. Without them a source requires
`kachnitel_admin.required_role` and appears on the dashboard.

```php
use Kachnitel\AdminBundle\DataSource\DashboardAwareDataSourceInterface;
use Kachnitel\AdminBundle\DataSource\PermissionAwareDataSourceInterface;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;

class AuditDataSource implements DataSourceInterface, PermissionAwareDataSourceInterface, DashboardAwareDataSourceInterface
{
    // ...

    public function getPermissions(): array
    {
        return [
            AdminEntityVoter::ADMIN_INDEX => 'ROLE_AUDITOR',
            AdminEntityVoter::ADMIN_SHOW => 'ROLE_AUDITOR',
            AdminEntityVoter::ADMIN_DELETE => false,
        ];
    }

    public function isShownOnDashboard(): bool
    {
        return false;
    }
}
```

Keys of `getPermissions()` are the `AdminEntityVoter::ADMIN_*` constants; any other key throws.
This differs from `#[Admin(permissions: ...)]`, which is keyed by `'index'`, `'show'` and so on. The values mean the same:

- A role **replaces** the global role, so `ROLE_AUDITOR` alone can open the source's pages. The dashboard itself still requires the global role.
- `false` disables the action for everyone.
- Unlisted actions use the global role.

It controls the dashboard card (`ADMIN_INDEX`), both pages (`ADMIN_INDEX`, `ADMIN_SHOW`), the list component and the row's View link.
`supportsAction()` still decides what the source can do at all.

Batch delete also needs the source to implement `BatchActionDataSourceInterface` (see [Batch actions](#batch-actions)). Without it the list shows no checkboxes or Delete button.

`isShownOnDashboard()` only hides the card. The pages stay reachable by URL.

## Value Objects

### ColumnMetadata

Describes how a column should be displayed:

```php
use Kachnitel\DataSourceContracts\ColumnMetadata;

// Full constructor
$column = new ColumnMetadata(
    name: 'createdAt',
    label: 'Created At',
    type: 'datetime',
    sortable: true,
    template: 'admin/columns/date.html.twig',
);

// Factory with defaults
$column = ColumnMetadata::create('name', 'Product Name', 'string');
$column = ColumnMetadata::create('price'); // Auto-generates label "Price"
```

**Supported types:** `string`, `integer`, `boolean`, `datetime`, `date`, `json`, `text`, `collection`

### FilterMetadata

Describes how a filter should be rendered:

```php
use Kachnitel\DataSourceContracts\FilterMetadata;

// Text search filter
$filter = FilterMetadata::text('name', 'Name', 'Search...');

// Number filter
$filter = FilterMetadata::number('quantity', 'Quantity', '>=');

// Date filters
$filter = FilterMetadata::date('createdAt', 'Created After', '>=');
$filter = FilterMetadata::dateRange('updatedAt', 'Updated');

// Enum/select filter
$filter = FilterMetadata::enum('status', ['active', 'inactive', 'pending']);

// Enum from PHP backed enum class
$filter = FilterMetadata::enumClass('status', OrderStatus::class);

// Boolean filter
$filter = FilterMetadata::boolean('active', 'Active');

// Collection filter (ManyToMany / OneToMany)
$filter = FilterMetadata::collection('tags', searchFields: ['name', 'display']);
```

## DataSource Providers

### Global Search Awareness

Implement `SearchAwareDataSourceInterface` to advertise which columns are included
in the global search. They are listed in the help next to the search input, shown on
hover or click:

```php
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\DataSourceContracts\SearchAwareDataSourceInterface;

class MyDataSource implements DataSourceInterface, SearchAwareDataSourceInterface
{
    // ...

    public function getGlobalSearchColumnLabels(): array
    {
        return ['Name', 'Description', 'Email'];
    }
}
```

`DoctrineDataSource` implements this automatically. Custom data sources may
implement it to provide the same UX improvement.

## Debugging

### Interactive Mode

```bash
bin/console debug:datasource
```

Lists all registered data sources and prompts you to select one to view details:

```
Registered Data Sources
=======================

Found 3 data source(s)

 -------------- --------------- --------- ----------------------------------------
  Identifier     Label           Type      Class
 -------------- --------------- --------- ----------------------------------------
  Product        Products        Doctrine  Kachnitel\AdminBundle\DataSource\DoctrineDataSource
  Category       Categories      Doctrine  Kachnitel\AdminBundle\DataSource\DoctrineDataSource
  api-products   API Products    Custom    App\DataSource\ApiProductDataSource
 -------------- --------------- --------- ----------------------------------------

 Select a data source to see details:
  [0] Product
  [1] Category
  [2] api-products
 >
```

### Direct Access

```bash
bin/console debug:datasource --identifier=Product
# or
bin/console debug:datasource -i Product
```

### Data Source Details

The detail view displays comprehensive information:

- **Basic Information**: Identifier, label, icon, type, class, ID field
- **Pagination Defaults**: Default sort field, direction, items per page
- **Supported Actions**: Which CRUD actions are available (`index`, `show`, `new`, `edit`, `delete`, `batch_delete`)
- **Columns**: Column definitions with name, label, type, sortable status, and custom templates
- **Filters**: Filter definitions with name, label, type, operator, and enum options

## API Reference

**Key Interfaces & Classes:**

| Class | Purpose |
|-------|---------|
| [`DataSourceInterface`](https://github.com/kachnitel/datasource-contracts) | Contract for all data sources — implement this to create custom data providers |
| [`DataSourceProviderInterface`](https://github.com/kachnitel/datasource-contracts) | Registry-like service that returns all available data sources |
| [`ColumnMetadata`](https://github.com/kachnitel/datasource-contracts) | Describes a column: name, label, type, sortability, template, grouping |
| [`FilterMetadata`](https://github.com/kachnitel/datasource-contracts) | Describes a filter: type, operator, options, placeholders, etc. Factory methods for common patterns |
| [`DoctrineDataSource`](../src/DataSource/DoctrineDataSource.php) | Built-in data source for Doctrine ORM entities |
| [`DoctrineDataSourceFactory`](../src/DataSource/DoctrineDataSourceFactory.php) | Automatically creates `DoctrineDataSource` instances for `#[Admin]` entities |

> The first four now live in the standalone [`kachnitel/datasource-contracts`](https://github.com/kachnitel/datasource-contracts)
> package (`Kachnitel\DataSourceContracts\...` namespace) rather than this bundle's own `src/` tree — see that
> repository for their source and full API docs. Only `DoctrineDataSource` and `DoctrineDataSourceFactory`,
> the bundle's own Doctrine-backed implementation, remain here.

**ColumnMetadata Factory Methods:**
```php
ColumnMetadata::create(string $name, ?string $label = null, string $type = 'string', ...)
```

**FilterMetadata Factory Methods:**
```php
FilterMetadata::text($name, $label, $placeholder)
FilterMetadata::number($name, $label, $operator)
FilterMetadata::date($name, $label, $operator)
FilterMetadata::dateRange($name, $label)
FilterMetadata::enum($name, $options, $label, $showAllOption, $multiple)
FilterMetadata::enumClass($name, $enumClass, $label, ...)
FilterMetadata::boolean($name, $label, $showAllOption)
FilterMetadata::collection($name, $searchFields, $label, ...)
```

See the source files above for complete method signatures and constructor parameters.

## Batch actions

Implement `BatchActionDataSourceInterface` to run actions on selected rows, for example through an API. `DoctrineDataSource` already implements it for delete.

A `delete` entry in `getBatchActions()` is what offers batch delete. For delete only, use the trait and write `executeBatchAction()`:

```php
final class OrderApiDataSource implements BatchActionDataSourceInterface
{
    use BatchDeleteActionTrait;

    public function executeBatchAction(string $name, array $items): array
    {
        // $items is keyed by ID; return the IDs that were deleted
        return $this->client->deleteOrders(array_keys($items));
    }
}
```

For more actions, write `getBatchActions()` and match on `$name`:

```php
public function getBatchActions(): array
{
    return [new BatchAction(name: 'sync', label: 'Sync Selected', permission: 'ROLE_ADMIN')];
}
```

- The bundle loads each ID with `find()` and skips missing ones.
- IDs you do not return stay selected.
- `delete` always requires `ADMIN_DELETE`, in addition to its own `permission` and `voterAttribute`. Other actions require their `permission` and `voterAttribute`, if set. An action with neither is available to anyone who can view the list.
- Running any action, including `delete`, requires `ADMIN_INDEX` on the data source. It is checked again when the action runs, not only when the list renders.
- Object authorization only covers `#[Admin(enableObjectAuth: true)]` classes, so enforce your own row rules in `executeBatchAction()`.
- `route`, `url` and `liveComponent` are ignored here.
- If your app overrides `_BatchActionsBar.html.twig`, copy the `showDelete`, `dataSourceActions` and `dataSourceId` handling into it.
