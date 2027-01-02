# Kachnitel Admin Bundle

<!-- BADGES -->
![Tests](<https://img.shields.io/badge/tests-2308%20passed-brightgreen>)
![Coverage](<https://img.shields.io/badge/coverage-99%25-brightgreen>)
![Assertions](<https://img.shields.io/badge/assertions-5398-blue>)
![PHPStan](<https://img.shields.io/badge/PHPStan-10-brightgreen>)
![PHPMD](<https://img.shields.io/badge/PHPMD-clean-brightgreen>)
![Code Style](<https://img.shields.io/badge/code%20style-clean-brightgreen>)
![jscpd](<https://img.shields.io/badge/jscpd-0.1%25-brightgreen>)
![Vitest](<https://img.shields.io/badge/vitest-40%20passed-brightgreen>)
![PHP](<https://img.shields.io/badge/PHP-&gt;=8.4-777BB4?logo=php&logoColor=white>)
![Symfony](<https://img.shields.io/badge/Symfony-^7.4|^8.0-000000?logo=symfony&logoColor=white>)
<!-- BADGES -->

A modern Symfony admin bundle powered by [LiveComponents](https://symfony.com/bundles/ux-live-component/current/index.html). Add the `#[Admin]` attribute to your entity and get a full CRUD interface with search, filters, pagination, and batch actions.

<details>
<summary><strong>Why another admin bundle?</strong></summary>
#### Motivation

I have struggled with keeping my controllers DRY as my applications grew. All my attempts at solving the issue eventually timed perfectly with [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) growing up into a mature and stable UX system. This bundle is the result of my attempts at previous reusable tables and admin generators, rebuilt on top of Live Components at its core.

While there's excellent admin bundles out there, I felt like defining their configuration replaced my controller problem with a new "configuration problem". I wanted something that was easy to get started with, non-repetitive, but also flexible enough to handle complex use cases while leaning on established patterns.

By leveraging Symfony UX, I was able to create a bundle that provides an admin interface with minimal boilerplate, while still allowing for deep customization through Twig templates and your own components.
</details>

## Quick Start

### 1. Install

```bash
composer require kachnitel/admin-bundle
```

### 2. Add attribute to any entity

```php
use Kachnitel\AdminBundle\Attribute\Admin;

#[Admin]
class Product
{
    // Your existing entity...
}
```

### 3. Visit `/admin`

Your entity appears with auto-detected columns, search, filters, and CRUD.

<details>
<summary><strong>Manual setup (if not using Symfony Flex)</strong></summary>

1. Enable the bundle in `config/bundles.php`, along its two dependency bundles:

```php
Kachnitel\DynamicFormBundle\KachnitelDynamicFormBundle::class => ['all' => true],
Kachnitel\EntityComponentsBundle\KachnitelEntityComponentsBundle::class => ['all' => true],
Kachnitel\AdminBundle\KachnitelAdminBundle::class => ['all' => true],
```

2. Import routes in `config/routes/kachnitel_admin.yaml`:
```yaml
kachnitel_admin:
    resource: '@KachnitelAdminBundle/config/routes.yaml'
    prefix: /admin
```

3. Create config in `config/packages/kachnitel_admin.yaml`:
```yaml
kachnitel_admin:
    base_layout: 'base.html.twig'  # Your app's base template
```

4. Add assets to your controllers.json (AssetMapper) or import them in your main JS file (Webpack Encore). See [Assets Guide](docs/ASSETS.md) for details.

</details>

## Configuration

<details>
<summary><strong>Control Your Columns</strong></summary>

**Default:** Auto-detection (zero config) - all properties shown automatically

**Basic configuration:** Specify columns and order:
```php
#[Admin(columns: ['id', 'name', 'price'])]
```
Or exclude: `excludeColumns: ['costPrice']`

**Advanced — role-based visibility:**
```php
#[ColumnPermission([AdminEntityVoter::ADMIN_SHOW => 'ROLE_HR'])]
private float $salary;
```

**Advanced — user-toggleable columns:**
```php
#[Admin(enableColumnVisibility: true)]
```

**Details:** [Configuration Guide](docs/CONFIGURATION.md#column-configuration) | [Column Visibility](docs/COLUMN_VISIBILITY.md)

</details>

<details>
<summary><strong>Customize the Look</strong></summary>

**Basic configuration:** Use your layout:
```yaml
kachnitel_admin:
    base_layout: 'base.html.twig'
```

**Theme:** Switch between Bootstrap and Tailwind:
```yaml
kachnitel_admin:
    theme: '@KachnitelAdmin/theme/tailwind.html.twig'
```

**Advanced — override type templates:**
```
templates/bundles/KachnitelAdminBundle/types/datetime/_preview.html.twig
```

**Advanced — entity-specific templates:**
```
templates/bundles/KachnitelAdminBundle/types/App/Entity/Product/price.html.twig
```

**Details:** [Template Overrides Guide](docs/TEMPLATE_OVERRIDES.md)

</details>

<details>
<summary><strong>Add Custom Row Actions</strong></summary>

**Basic configuration:** Route-based link, always visible:
```php
#[AdminAction(name: 'duplicate', label: 'Duplicate', route: 'app_product_duplicate')]
```

**Conditional:** Show based on an expression:
```php
#[AdminAction(name: 'approve', label: 'Approve', condition: 'entity.getStatus() == "pending"')]
```

**Advanced — service condition with confirmation:**
```php
#[AdminAction(
    name: 'refund',
    label: 'Refund',
    method: 'POST',
    condition: [RefundService::class, 'canRefund'],
    confirmMessage: 'Refund this order?',
)]
```

**Advanced — remove or replace the default Show/Edit:**
```php
#[AdminActionsConfig(exclude: ['edit'])]
#[AdminAction(name: 'show', label: 'Preview', icon: '🔍', override: true)]
```

**Details:** [Row Actions Guide](docs/ROW_ACTIONS.md)

</details>

<details>
<summary><strong>Auto-Generated Forms</strong></summary>

**Default:** Zero config — every `#[Admin]` entity gets New/Edit forms automatically, powered by [`kachnitel/dynamic-form-bundle`](https://github.com/kachnitel/dynamic-form-bundle):
```php
#[Admin(label: 'Products')]
class Product { }
// Visit /admin/product/new — fields generated from Doctrine metadata, no FormType written
```

**Custom FormType:** Hand-written (conventional naming, auto-discovered):
```php
// src/Form/ProductFormType.php
class ProductFormType extends AbstractType { /* ... */ }
```

**Advanced — custom LiveComponent** for extra behaviour (collection management, computed fields):
```php
#[AsLiveComponent(name: 'App:Form:PurchaseOrder')]
final class PurchaseOrderForm extends AbstractController
{
    use AdminFormComponentTrait;
    use AdminFormSaveTrait;
    // ...
}
```

**Field-level control:** Choose which fields can be edited (use `ColumnPermission` to hide them):
```php
#[AdminColumn(editable: false)]                         // read-only (disabled) on the form
#[AdminColumn(editable: 'entity.getStatus() != "locked"')]   // read-only when the expression is false
#[AdminColumn(editable: [OrderEditability::class, 'canEdit'])] // service condition with injected dependencies
```
The condition service implements `RowActionConditionInterface` and its method accepts the entity and returns `bool`.

**Details:** [Forms Guide](docs/FORMS.md)

</details>

<details>
<summary><strong>Archive / Soft-Delete Filtering</strong></summary>

**Basic configuration:** Point at a boolean field — the list hides archived rows by default, with a toggle to reveal them:
```php
#[Admin(label: 'Products', archiveExpression: 'item.isArchived()')]
class Product
{
    private bool $archived = false;

    public function isArchived(): bool
    {
        return $this->archived;
    }
}
```

**Soft-delete:** Nullable-datetime pattern:
```php
#[Admin(archiveExpression: 'item.getDeletedAt()')]
class Order
{
    private ?\DateTimeImmutable $deletedAt = null;

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }
}
```

**Advanced — global default** for all entities, with a role-gated toggle:
```yaml
kachnitel_admin:
    archive:
        expression: 'item.getDeletedAt()'
        role: 'ROLE_ADMIN'
```

**Advanced — per-entity opt-out** when a global default is configured:
```php
#[Admin(label: 'Categories', archiveDisabled: true)]
```

**Details:** [Archive Guide](docs/ARCHIVE.md)

</details>

## Entity identifiers

Entities need a single-column ID that is an integer, or a
[Symfony UUID or ULID](https://symfony.com/doc/current/components/uid.html)
(Doctrine type `uuid` or `ulid`). Routes, forms, batch actions, collection
dialogs and ID filters work with each. Composite keys and free-form string keys
such as slugs are not supported by the entity pages.

## Features

**Core**
- **Easy start** - Add `#[Admin]` to entity, auto-detects columns ([Configuration](docs/CONFIGURATION.md))
- **Auto-Generated Forms** - Zero-config create/edit forms from Doctrine metadata via [`kachnitel/dynamic-form-bundle`](https://github.com/kachnitel/dynamic-form-bundle), including associations and [collections](docs/DYNAMIC_FORM_COLLECTIONS.md); drop in a hand-written FormType any time you need more control ([Forms](docs/FORMS.md))
- **Highly Customizable** - From [cell level templates](docs/TEMPLATE_OVERRIDES.md#common-override-scenarios) to entire layout overrides using [Symfony's Twig inheritance](https://symfony.com/doc/current/bundles/override.html#templates) ([Template Overrides](docs/TEMPLATE_OVERRIDES.md))
- **LiveComponent-Powered** - Real-time search, filters, and updates without full page reloads ([Filters](docs/FILTERS.md))

**Advanced** — opt in per entity
- **Multi-Layer Permissions** - Entity, action, and column-level control ([Object-Level Authorization](docs/OBJECT_AUTHORIZATION.md), [Column Visibility](docs/COLUMN_VISIBILITY.md))
- **Row Actions** — Per-row buttons with conditions, permissions, and priority ordering; extend defaults or replace them ([Row Actions](docs/ROW_ACTIONS.md))
- **Batch Actions** — Multi-select and bulk operations ([Batch Actions](docs/BATCH_ACTIONS.md))
- **Inline Editing** - Edit any field in-place, with type-aware inputs and per-column permission guards ([Inline Editing](docs/INLINE_EDIT.md))
- **Inline Add** — Create related entities without leaving the current form ([Inline Add](docs/INLINE_ADD.md))
- **Collection Dialog** — Browse collection items in a scoped, searchable dialog ([Collection Dialog](docs/COLLECTION_DIALOG.md))
- **Archive / Soft-Delete** — Hide archived rows by default with a live toggle; works with boolean flags and nullable-datetime fields; no Doctrine filter needed ([Archive](docs/ARCHIVE.md))
- **Column Visibility** - Show/hide columns with session or database-backed preferences ([Column Visibility](docs/COLUMN_VISIBILITY.md), [Preferences Storage](docs/PREFERENCES_STORAGE.md))
- **Custom Columns** — Virtual, template-driven columns not backed by a Doctrine field ([Custom Columns](docs/CUSTOM_COLUMNS.md))
- **Related Columns** — Show, sort and filter a related entity's property, such as `order.status` ([Related Columns](docs/RELATED_COLUMNS.md))
- **Composite Columns** — Group related properties into a single stacked table cell with `#[AdminColumn(group: '...')]` ([Composite Columns](docs/COMPOSITE_COLUMNS.md))
- **Object-Level Authorization** — Instance-level checks (not just class-level) for show/edit/new/delete/archive via a plain Symfony voter — e.g. let `ROLE_SALES` edit customer contacts and `ROLE_PURCHASING` edit vendor contacts ([Object-Level Authorization](docs/OBJECT_AUTHORIZATION.md))
- **Entity URLs** — Link to related entities' admin pages from your own templates ([Entity URLs](docs/ENTITY_URLS.md))
- **DataSource Abstraction** - Display data from external APIs, audit logs, or any source via [`kachnitel/datasource-contracts`](https://github.com/kachnitel/datasource-contracts) ([DataSource](docs/DATASOURCE.md))

## Documentation

#### Getting Started

| Guide | Description |
|-------|-------------|
| [Configuration](docs/CONFIGURATION.md) | Entity attributes and bundle config |
| [Filters](docs/FILTERS.md) | Automatic filtering and customization |
| [Forms](docs/FORMS.md) | Auto-generated and custom create/edit forms |
| [Template Overrides](docs/TEMPLATE_OVERRIDES.md) | Customize the admin appearance |

#### Customizing Behavior

| Guide | Description |
|-------|-------------|
| [Row Actions](docs/ROW_ACTIONS.md) | Custom action buttons per row — conditions, ordering, providers |
| [Batch Actions](docs/BATCH_ACTIONS.md) | Multi-select and bulk operations |
| [Archive](docs/ARCHIVE.md) | Soft-delete / archive filtering with show/hide toggle |
| [Custom Columns](docs/CUSTOM_COLUMNS.md) | Virtual, template-driven columns not backed by a Doctrine field |
| [Related Columns](docs/RELATED_COLUMNS.md) | Show, sort and filter a related entity's property (`order.status`) |

#### Advanced

| Guide | Description |
|-------|-------------|
| [Inline Editing](docs/INLINE_EDIT.md) | Per-field in-place editing in list views |
| [Inline Add](docs/INLINE_ADD.md) | Create related entities without leaving the current form |
| [Collection Dialog](docs/COLLECTION_DIALOG.md) | Browse collection items in a scoped, searchable dialog |
| [Object-Level Authorization](docs/OBJECT_AUTHORIZATION.md) | Instance-level (not just class-level) permission checks via a plain Symfony voter |
| [Composite Columns](docs/COMPOSITE_COLUMNS.md) | Group related properties into one stacked table cell |
| [Column Visibility](docs/COLUMN_VISIBILITY.md) | Permissions and user preferences |
| [Preferences Storage](docs/PREFERENCES_STORAGE.md) | Persist user preferences beyond the session |
| [Dynamic Form Collections](docs/DYNAMIC_FORM_COLLECTIONS.md) | Collection associations in auto-generated forms |
| [DataSource](docs/DATASOURCE.md) | Non-Doctrine data sources |
| [Entity URLs](docs/ENTITY_URLS.md) | Link to related entities' admin pages from your own templates |

#### Project

| Guide | Description |
|-------|-------------|
| [Assets](docs/ASSETS.md) | AssetMapper and Webpack Encore setup |
| [Development](docs/DEVELOPMENT.md) | Contributing and running tests |
| [Public API](docs/PUBLIC_API.md) | What semantic versioning covers |
| [Upgrade Guide](UPGRADE.md) | Migrating between major versions |

<details>
<summary><strong>How does this compare to EasyAdmin?</strong></summary>

EasyAdmin and SonataAdmin use PHP configuration, while this bundle leans heavily on a single Live Component with Twig templates for customization. This allows for real-time UI updates, and separates configuration (security, columns) from presentation (templates).

**[Full comparison](docs/COMPARISON.md)** - philosophy, features, and when to choose each.

</details>

## Requirements

- PHP 8.4 or higher
- Symfony 7.4 / 8.0
- Doctrine ORM 3.5+
- [`kachnitel/datasource-contracts`](https://github.com/kachnitel/datasource-contracts) (pulled automatically by Composer)
- [`kachnitel/dynamic-form-bundle`](https://github.com/kachnitel/dynamic-form-bundle) (pulled automatically by Composer — licensed MPL-2.0, a file-level copyleft compatible with this bundle's MIT license and with closed-source deployments)

## License

MIT License - see [LICENSE](LICENSE) file for details.