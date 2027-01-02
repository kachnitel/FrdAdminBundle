# Template Overrides Guide

Customize the admin interface appearance by overriding templates.

## Quick Start

**Most common customization** - use your app's base layout:

```yaml
# config/packages/kachnitel_admin.yaml
kachnitel_admin:
    base_layout: 'layout.html.twig'
```

**Override a specific template** - place it in your app:

```
templates/bundles/KachnitelAdminBundle/
└── types/
    └── datetime/
        └── _preview.html.twig   # Overrides datetime display
```

**Replace one entity's whole show/edit/index page** - add a `views/` template:

```
templates/bundles/KachnitelAdminBundle/admin/App/Entity/Product/views/show.html.twig
```

See [Page Template Overrides](#page-template-overrides).

## Table of Contents

- [How Template Overrides Work](#how-template-overrides-work)
- [Configuring Base Layout](#configuring-base-layout)
- [CSS Theming](#css-theming)
- [Template Hierarchy](#template-hierarchy)
- [Page Template Overrides](#page-template-overrides)
- [Override Locations](#override-locations)
- [Common Override Scenarios](#common-override-scenarios)
- [Icons](#icons)
- [Important Limitations](#important-limitations)
- [Testing Your Overrides](#testing-your-overrides)

## How Template Overrides Work

Uses Symfony's standard bundle override mechanism:

1. **Application override** (priority) - `templates/bundles/KachnitelAdminBundle/`
2. **Bundle template** (fallback) - `vendor/kachnitel/admin-bundle/templates/`

## Configuring Base Layout

The easiest way to integrate the admin bundle with your application's design is to configure the `base_layout` option.

### Quick Setup

In `config/packages/kachnitel_admin.yaml`:

```yaml
kachnitel_admin:
    base_layout: 'layout.html.twig'  # Your app's base layout
```

All admin templates (`dashboard.html.twig`, `index_live.html.twig`, `edit.html.twig`, etc.) will automatically extend your specified layout.

### What Admin Templates Provide

Admin templates provide these blocks for your base layout:

- `{% block title %}` - Page title (e.g., "Admin Dashboard", "Edit Product")
- `{% block headerTitle %}` - Page header (optional, for breadcrumbs or page titles)
- `{% block headerButtons %}` - Action buttons in header (e.g., "New" button)
- `{% block content %}` - Main page content

### Example Integration

**Your app layout** (`templates/layout.html.twig`):
```twig
<!DOCTYPE html>
<html>
<head>
    <title>{% block title %}My App{% endblock %}</title>
</head>
<body>
    <header>
        <h1>{% block headerTitle %}{% endblock %}</h1>
        <div>{% block headerButtons %}{% endblock %}</div>
    </header>
    <main>
        {% block content %}{% endblock %}
    </main>
</body>
</html>
```

**Admin template** (automatically uses your layout):
```twig
{% extends kachnitel_admin_base_layout ?: '@KachnitelAdmin/admin/base.html.twig' %}

{% block title %}Product List{% endblock %}
{% block headerTitle %}Products{% endblock %}
{% block content %}
    {# Admin content here #}
{% endblock %}
```

### Default Behavior

If `base_layout` is not configured (null), admin templates use the bundle's minimal default layout at `@KachnitelAdmin/admin/base.html.twig`.

## CSS Theming

The bundle uses Twig macros for CSS classes, making it easy to switch between CSS frameworks or customize styling.

### Built-in Themes

Two themes are included:

- **Bootstrap 5** (default): `@KachnitelAdmin/theme/bootstrap.html.twig`
- **Tailwind CSS**: `@KachnitelAdmin/theme/tailwind.html.twig`

### Switching to Tailwind

```yaml
# config/packages/kachnitel_admin.yaml
kachnitel_admin:
    theme: '@KachnitelAdmin/theme/tailwind.html.twig'
```

### Creating a Custom Theme

To change only some classes, [extend a built-in theme](#extending-a-built-in-theme) instead. A theme written from scratch must supply every class itself; a macro it does not define renders as empty:

```twig
{# templates/admin/theme.html.twig #}

{# Buttons #}
{% macro btn_primary() %}my-custom-btn my-custom-btn-primary{% endmacro %}
{% macro btn_danger() %}my-custom-btn my-custom-btn-danger{% endmacro %}
{% macro btn_sm() %}my-custom-btn-sm{% endmacro %}

{# Forms #}
{% macro form_input() %}my-custom-input{% endmacro %}
{% macro form_input_sm() %}my-custom-input my-custom-input-sm{% endmacro %}
{% macro form_checkbox() %}my-custom-checkbox{% endmacro %}

{# Tables #}
{% macro table() %}my-custom-table{% endmacro %}

{# Text #}
{% macro text_muted() %}my-custom-muted{% endmacro %}

{# ... see theme files for full list of available macros #}
```

Then configure it:

```yaml
kachnitel_admin:
    theme: 'admin/theme.html.twig'
```

### Extending a Built-in Theme

This is the recommended way to customize a theme. `{% extends %}` a built-in theme and define only the macros you want to change. Every other macro is inherited, including macros added in later releases.

```twig
{# templates/admin/theme.html.twig #}
{% extends '@KachnitelAdmin/theme/bootstrap.html.twig' %}

{# replace a macro #}
{% macro btn_primary() %}btn btn-lg btn-primary{% endmacro %}

{# append to the original #}
{% macro btn_danger() %}
    {%- import '@KachnitelAdmin/theme/bootstrap.html.twig' as base -%}
    {{ base.btn_danger() }} text-uppercase
{%- endmacro %}
```

A theme that only `import`s a built-in theme and re-declares its macros does not inherit new ones, so those elements stay unstyled until you add them. Prefer `extends`.

### Available CSS Macros

| Macro | Bootstrap Default | Used For |
|-------|------------------|----------|
| `btn_primary()` | `btn btn-primary` | Primary action buttons |
| `btn_danger()` | `btn btn-danger` | Delete/destructive buttons |
| `btn_outline_primary()` | `btn btn-outline-primary` | Secondary action buttons |
| `btn_sm()` | `btn-sm` | Small button modifier |
| `form_input()` | `form-control` | Text inputs |
| `form_input_sm()` | `form-control form-control-sm` | Small inputs (filters) |
| `form_checkbox()` | `form-check-input` | Checkboxes |
| `table()` | `table table-hover` | Data tables |
| `text_muted()` | `text-muted` | Muted/secondary text |
| `pagination()` | `pagination pagination-sm mb-0` | Pagination wrapper |
| `page_link()` | `page-link` | Pagination links |

See `templates/theme/bootstrap.html.twig` for the complete list.

### How Templates Use Themes

Templates read theme macros through the `admin_css()` function:

```twig
<button class="{{ admin_css('btn_primary') }}">Save</button>
<input type="text" class="{{ admin_css('form_input') }}">
<table class="{{ admin_css('table') }}">...</table>
```

It returns the macro from the configured theme (`kachnitel_admin_theme`), including macros the theme inherits through `extends`. If the theme has no such macro, it returns an empty string: the element renders without those classes and the page still works. In debug mode the missing macro is logged as a warning (`Theme "…" has no macro "…"`), so check your logs or the profiler after upgrading.

Use `admin_css()` in your template overrides too. Importing the theme and calling `css.btn_primary()` still works, but fails with an error if the theme lacks that macro.

## Template Hierarchy

### Property Rendering Hierarchy

When rendering properties, the bundle uses a **three-level fallback system** with separate hierarchies for Doctrine entities and custom DataSources.

```
1. Source-Specific Property   ← Most specific
2. Type-Specific Template     ← types/{type}/_preview.html.twig
3. Default Fallback           ← types/_preview.html.twig
```

The **source-specific path** differs based on configuration:

| Source | Configuration | Template Path |
|--------|---------------|----------------|
| Doctrine Entity | `#[Admin]` attribute on entity class | `types/{ClassName}/{property}.html.twig` |
| Custom DataSource | `DataSourceInterface` implementation | `types/data/{dataSourceId}/{column}.html.twig` |

**Example:** Rendering a `status` property (string type)

| Source | 1st Check | 2nd Check | Fallback |
|--------|-----------|-----------|----------|
| `User` entity | `types/App/Entity/User/status.html.twig` | `types/string/_preview.html.twig` | `types/_preview.html.twig` |
| `audit-log` datasource | `types/data/audit-log/status.html.twig` | `types/string/_preview.html.twig` | `types/_preview.html.twig` |

**Note:** If a column has a custom `template` property set in its `ColumnMetadata`, that template takes highest priority and bypasses the hierarchy entirely.

The data source show page resolves templates in the same order, with `cell` set to `false`.
Empty output renders as `-` there.
The built-in `json` template is compact and truncated in list cells, and pretty-printed elsewhere.
The show page also follows `getColumnGroups()`: each group gets a heading row with its columns below.

### Related columns

A column such as `order.status` first looks for a template named after the whole path
on the listed entity (`types/App/Entity/LineItem/order.status.html.twig`), then falls
back to whatever renders `status` on `Order`. The full order is in
[Related columns](RELATED_COLUMNS.md#cell-templates).

## Page Template Overrides

Replace the whole index / show / edit / new page for one entity, or the index / show page of one data source.
The override extends the bundle's page template and overrides only what it needs, usually `content`. The page
title, header buttons and layout stay as they are.

This is separate from the [property rendering hierarchy](#template-hierarchy) above, which controls how a single
cell or value is displayed.

### Resolution order

First hit wins:

| # | Source | Entity | Data source |
|---|--------|--------|-------------|
| 1 | Explicit mapping | `#[Admin(templates: [...])]` | `TemplateAwareDataSourceInterface::getTemplates()` |
| 2 | Convention path | `@KachnitelAdmin/admin/{FQCN}/views/{action}.html.twig` | `@KachnitelAdmin/admin/data/{id}/views/{action}.html.twig` |
| 3 | Bundle default | `admin/{index_live,show,edit,new}.html.twig` | `admin/datasource_{index,show}.html.twig` |

A template named in step 1 that does not exist throws a `LogicException`. It is treated as a misconfiguration,
not as a reason to fall back.

`{FQCN}` is the fully-qualified class name written as a path, e.g. `App\Entity\Product` becomes
`App/Entity/Product`. The `views/` folder keeps page overrides apart from partials and from the
`types/{FQCN}/{property}.html.twig` property templates, so an entity with a `show` property cannot collide with
the `show` page.

| Action | Entity file | Extends |
|--------|-------------|---------|
| `index` | `views/index.html.twig` | `@KachnitelAdmin/admin/index_live.html.twig` |
| `show` | `views/show.html.twig` | `@KachnitelAdmin/admin/show.html.twig` |
| `edit` | `views/edit.html.twig` | `@KachnitelAdmin/admin/edit.html.twig` |
| `new` | `views/new.html.twig` | `@KachnitelAdmin/admin/new.html.twig` |

The file is called `index`, not `index_live`; the extended bundle template keeps its internal name.
Data sources only have `index` (extends `datasource_index.html.twig`) and `show` (extends `datasource_show.html.twig`).

### Convention: drop a file in

```
templates/bundles/KachnitelAdminBundle/admin/App/Entity/Product/views/show.html.twig
```

```twig
{# Keep the bundle's title, header buttons and layout; replace only the body. #}
{% extends '@KachnitelAdmin/admin/show.html.twig' %}

{% block content %}
    {# The bundle's content block also renders the archive banner: include it again, or call parent() #}
    {{ include('@KachnitelAdmin/admin/_archive_banner.html.twig') }}

    <section class="product-hero">
        <h2>{{ entity.name }}</h2>
        <p>{{ entity.description }}</p>
    </section>
{% endblock %}
```

To add to the default body instead of replacing it:

```twig
{% extends '@KachnitelAdmin/admin/show.html.twig' %}

{% block content %}
    <section class="product-hero">…</section>
    {{ parent() }}
{% endblock %}
```

> **Archive banner:** `show.html.twig` and `edit.html.twig` render `_archive_banner.html.twig` inside the `content`
> block. Overriding `content` without calling `parent()` drops it, so include it yourself as in the first example.

> **`@!` when you also override the page globally:** `extends '@KachnitelAdmin/admin/show.html.twig'` resolves to
> *your* `templates/bundles/KachnitelAdminBundle/admin/show.html.twig` if one exists. If that file is itself a
> partial override, extend the bundle original with `@!KachnitelAdmin/admin/show.html.twig` instead. Without a
> global override of the same page, plain `@KachnitelAdmin/...` is correct.

### Attribute: keep templates in your app

Use `#[Admin(templates: [...])]` when templates should live outside `templates/bundles/`, or when one template
should serve several entities.

```php
#[Admin(templates: [
    'show' => 'admin/product/show.html.twig',
    'edit' => 'admin/product/edit.html.twig',
])]
class Product {}
```

```twig
{# templates/admin/product/show.html.twig #}
{% extends '@KachnitelAdmin/admin/show.html.twig' %}

{% block content %}…{% endblock %}
```

Keys are `index`, `show`, `edit` and `new`. An action you omit uses the convention path, then the default, so you
can mix the two.

### Data sources

Doctrine entities always use the entity pages above. Custom data sources can implement
`TemplateAwareDataSourceInterface`:

```php
use Kachnitel\AdminBundle\DataSource\TemplateAwareDataSourceInterface;
use Kachnitel\DataSourceContracts\DataSourceInterface;

class AuditLogDataSource implements DataSourceInterface, TemplateAwareDataSourceInterface
{
    public function getTemplates(): array
    {
        return ['show' => 'admin/audit/show.html.twig'];
    }

    // ...
}
```

Or use the convention path, with the data source's identifier:

```
templates/bundles/KachnitelAdminBundle/admin/data/audit-log/views/index.html.twig
```

An `index` override that replaces `content` must render the list itself, or call `parent()`:

```twig
{% extends '@KachnitelAdmin/admin/datasource_index.html.twig' %}

{% block content %}
    <p class="notice">Read-only.</p>
    {{ parent() }}
{% endblock %}
```

Find your data source's identifier with `bin/console debug:datasource` or its `getIdentifier()` method. Identifiers
may only contain letters, digits, `_`, `.` and `-` to be matched by the convention path.

### Variables available

| Page | Variables |
|------|-----------|
| index | `entityClass`, `entityShortClass`, `entityLabel`, `scope` |
| show | `entity`, `entityClass`, `entityLabel`, `breadcrumbs` |
| edit | `entity`, `entityClass`, `entityLabel`, `formTypeClass`, `formComponentName`, `breadcrumbs` |
| new | `entityClass`, `entityLabel`, `formTypeClass`, `formComponentName`, `breadcrumbs` |
| data source index | `dataSourceId`, `dataSource` |
| data source show | `dataSourceId`, `dataSource`, `item` |

### Custom controllers

`GenericAdminController` and `DataSourceController` resolve these templates. A custom controller that extends
`AbstractAdminController` and renders its own page is not affected: override `getShowTemplate()` and friends there,
or inject `AdminTemplateResolver` and call `resolveForEntity()`.

## Override Locations

### Directory Structure

```
templates/bundles/KachnitelAdminBundle/
├── admin/                      # Admin page templates
│   ├── index_live.html.twig    # Entity list page (wraps LiveComponent)
│   ├── show.html.twig          # Entity detail page
│   ├── edit.html.twig          # Entity edit page
│   ├── new.html.twig           # Entity create page
│   ├── dashboard.html.twig     # Admin dashboard
│   │
│   ├── App/Entity/Product/     # Per-entity page overrides (Doctrine)
│   │   └── views/
│   │       ├── index.html.twig
│   │       ├── show.html.twig
│   │       ├── edit.html.twig
│   │       └── new.html.twig
│   │
│   └── data/audit-log/         # Per-data-source page overrides
│       └── views/
│           ├── index.html.twig
│           └── show.html.twig
│
├── components/                 # LiveComponent templates
│   ├── EntityList.html.twig    # Main entity list component
│   ├── ColumnFilter.html.twig  # Column filter component
│   └── EntityList/
│       └── _RowActions.html.twig   # Row actions template
│
└── types/                      # Property rendering templates
    ├── _preview.html.twig      # Default property rendering
    ├── _collection.html.twig   # Default collection rendering
    │
    ├── boolean/                # Type-specific templates
    │   └── _preview.html.twig
    ├── datetime/
    │   └── _preview.html.twig
    ├── datetime_immutable/
    │   └── _preview.html.twig
    │
    ├── App/Entity/             # Entity-specific templates (Doctrine)
    │   ├── User/
    │   │   ├── _preview.html.twig  # All User properties
    │   │   ├── email.html.twig     # User.email specifically
    │   │   └── avatar.html.twig    # User.avatar specifically
    │   └── Product/
    │       └── price.html.twig
    │
    └── data/                   # DataSource-specific templates
        ├── audit-log/          # Overrides for 'audit-log' datasource
        │   ├── action.html.twig
        │   └── changes.html.twig
        └── my-datasource/      # Overrides for 'my-datasource'
            └── status.html.twig
```

## Common Override Scenarios

### 1. Override Property Rendering Globally

Change how ALL properties of a specific type are rendered:

```twig
{# templates/bundles/KachnitelAdminBundle/types/datetime/_preview.html.twig #}
{% if value %}
    <time datetime="{{ value|date('c') }}">
        {{ value|date('Y-m-d H:i') }}
    </time>
{% else %}
    <span class="text-muted">—</span>
{% endif %}
```

**Available Variables:**
- `value` - The property value
- `entity` - The root entity object
- `property` - Property name as string
- `cell` - Boolean indicating if rendering in table cell

### 2. Override Specific Entity Property

Customize rendering for ONE specific property:

```twig
{# templates/bundles/KachnitelAdminBundle/types/App/Entity/User/email.html.twig #}
<a href="mailto:{{ value }}" class="text-decoration-none">
    <span class="material-icons">email</span>
    {{ value }}
</a>
```

### 3. Override All Properties of an Entity

Apply custom rendering to ALL properties of an entity:

```twig
{# templates/bundles/KachnitelAdminBundle/types/App/Entity/User/_preview.html.twig #}
{% if value is null %}
    <span class="text-muted">N/A</span>
{% else %}
    {# Custom User property rendering #}
    <strong>{{ value }}</strong>
{% endif %}
```

### 4. Override DataSource-Specific Property

Custom DataSources use the `data/{dataSourceId}/` path instead of entity class:

```twig
{# templates/bundles/KachnitelAdminBundle/types/data/audit-log/changes.html.twig #}
{#
 # Custom rendering for the 'changes' column of the 'audit-log' datasource.
 #
 # Variables:
 # @var array|object value - The changes data
 # @var object entity - The row item
 # @var string property - Column name ('changes')
 #}
{% if value is iterable and value|length > 0 %}
    <ul class="list-unstyled mb-0">
        {% for field, change in value %}
            <li>
                <strong>{{ field }}:</strong>
                <del class="text-danger">{{ change.old ?? '(empty)' }}</del>
                → <ins class="text-success">{{ change.new ?? '(empty)' }}</ins>
            </li>
        {% endfor %}
    </ul>
{% else %}
    <span class="text-muted">No changes</span>
{% endif %}
```

**Note:** Find your datasource ID using `bin/console debug:datasource` or by checking the `getIdentifier()` method of your `DataSourceInterface` implementation.

### 5. Custom Column Templates (via `#[AdminCustomColumn]`)

Custom columns declared with `#[AdminCustomColumn]` use a **developer-specified template path** that bypasses the entire type hierarchy. The template is rendered with the same variables as any other cell template, but `value` is always `null` — use `entity` instead.

```twig
{# templates/admin/columns/full_name.html.twig #}
{# Available variables #}
{# entity   — the entity object                     #}
{# value    — always null for custom columns        #}
{# property — column name string, e.g. 'fullName'  #}
{# cell     — true (table cell context)             #}

{{ entity.firstName }} {{ entity.lastName }}
```

**Template priority for custom columns:** The specified `template` is used directly — no fallback hierarchy is applied.

See [CUSTOM_COLUMNS.md](./CUSTOM_COLUMNS.md) for the full feature guide.

<details>
<summary><strong>6. Override the Entity List Page</strong></summary>

To replace the list page for **one entity**, use a [page template override](#page-template-overrides)
(`admin/{FQCN}/views/index.html.twig` or `#[Admin(templates: ['index' => '...'])]`).

To replace it for **all entities**, override the bundle template itself:

```twig
{# templates/bundles/KachnitelAdminBundle/admin/index_live.html.twig #}
{% extends '@!KachnitelAdmin/admin/index_live.html.twig' %}    {# Extend the bundle's default #}
{# OR #}
{# {% extends 'admin_layout.html.twig' %} #}                   {# Your app's admin layout #}

{#
  @var string entityClass - Fully-qualified class name of the entity (e.g., App\Entity\Product)
  @var string entityShortClass - Short class name of the entity (e.g., Product)
#}
{% block title %}{{ entityShortClass }} Management{% endblock %}

{% block content %}
    <div class="custom-header">
        <h1>{{ entityShortClass }} List</h1>
        <p class="text-muted">Manage your {{ entityShortClass|lower }} records</p>
    </div>

    <twig:K:Admin:EntityList
        :entityShortClass="entityShortClass"
        style="border: 2px solid #007bff; padding: 1rem;"
    />
{% endblock %}
```

`entityShortClass` is used by `EntityList` to derive the FQCN from your configured `kachnitel_admin.entity_namespace`. Pass
`:entityClass="..."` explicitly only if this particular entity lives outside that namespace.

</details>

<details>
<summary><strong>6. Override the LiveComponent Itself (Advanced)</strong></summary>

Override the entire entity list component:

```twig
{# templates/bundles/KachnitelAdminBundle/components/EntityList.html.twig #}
{# IMPORTANT: Copy the ENTIRE template from the bundle, then modify #}

<div {{ attributes }}>
    {# Custom search UI #}
    <div class="custom-search-bar">
        <input type="text"
               data-model="search"
               value="{{ this.search }}"
               placeholder="Search...">
    </div>

    {# Custom table #}
    <table class="custom-table">
        {# ... your custom table structure ... #}
    </table>
</div>
```

**You MUST preserve:**
- `{{ attributes }}` on the root element
- `data-model` attributes for LiveComponent reactivity
- `data-action` attributes for actions

</details>

<details>
<summary><strong>7. Override Collection Display</strong></summary>

Change how collections (OneToMany, ManyToMany) are rendered:

```twig
{# templates/bundles/KachnitelAdminBundle/types/_collection.html.twig #}
{% if value is iterable and value is not empty %}
    <div class="badge bg-primary">
        {{ value|length }} items
    </div>
    <ul class="list-inline">
        {% for item in value|slice(0, 3) %}
            <li class="list-inline-item">{{ item.name ?? item.id }}</li>
        {% endfor %}
        {% if value|length > 3 %}
            <li class="list-inline-item text-muted">+{{ value|length - 3 }} more</li>
        {% endif %}
    </ul>
{% else %}
    <span class="text-muted">Empty</span>
{% endif %}
```

</details>

<details>
<summary><strong>8. Override Boolean Display</strong></summary>

Custom boolean rendering with icons:

```twig
{# templates/bundles/KachnitelAdminBundle/types/boolean/_preview.html.twig #}
{% if value is same as(true) %}
    <span class="badge bg-success">
        <span class="material-icons">check_circle</span>
        Yes
    </span>
{% elseif value is same as(false) %}
    <span class="badge bg-danger">
        <span class="material-icons">cancel</span>
        No
    </span>
{% else %}
    <span class="badge bg-secondary">Unknown</span>
{% endif %}
```

</details>

## Icons

Every `icon` in the admin — `#[AdminAction(icon:)]` on row and batch actions, the built-in
inline edit / archive / delete buttons, and `#[Admin(icon:)]` on dashboard cards — is rendered by
one partial:

```
@KachnitelAdmin/components/_Icon.html.twig
```

The value is a plain string. By default it is output as-is (HTML-escaped, no wrapper), so emoji
work out of the box and no configuration is needed. To use an icon font or SVG sprite, override the
partial once and every icon follows:

```twig
{# templates/bundles/KachnitelAdminBundle/components/_Icon.html.twig #}
<i class="bi bi-{{ icon }}" aria-hidden="true"></i>
```

```php
#[AdminAction(name: 'approve', label: 'Approve', icon: 'check-circle', route: 'app_approve')]
#[Admin(icon: 'box-seam')]
```

**Available variables:** `icon` — the string passed to the attribute (never empty).

Built-in buttons pass fixed emoji (`✏️` inline edit, `🗃` archive, `🗑` delete), which will reach
your override as the `icon` value; map them in your template if you use named icons.

## Important Limitations

### ⚠️ Use `{% extends '@!...' %}` if extending Bundle Templates

When you override a template, Symfony resolves `@KachnitelAdmin/template.html.twig` to YOUR override. This creates a circular reference. To avoid this, use the `@!KachnitelAdmin/...` syntax to bypass overrides and extend the original bundle template. See [Symfony Blog](https://symfony.com/blog/new-in-symfony-3-4-improved-the-overriding-of-templates#overriding-and-extending-templates).

**This WILL NOT work:**
```twig
{# templates/bundles/KachnitelAdminBundle/admin/index_live.html.twig #}
{% extends '@KachnitelAdmin/admin/index_live.html.twig' %}  {# ❌ CIRCULAR REFERENCE! #}
```

**Instead, do this:**
```twig
{# templates/bundles/KachnitelAdminBundle/admin/index_live.html.twig #}
{% extends '@!KachnitelAdmin/admin/index_live.html.twig' %}  {# ✅ Extends the bundle's default #}

{% block headerTitle %}Fancier title here{% endblock %}
```

This only applies when the override has the **same path** as the template it extends. A
[page template override](#page-template-overrides) under `admin/{FQCN}/views/` has a different path, so it can use
plain `@KachnitelAdmin/...` — unless you also override that page globally, in which case use `@!`.

### Entity-specific pages

Supported through [page template overrides](#page-template-overrides): use
`admin/{FQCN}/views/index.html.twig`, or `#[Admin(templates: ['index' => '...'])]`.

Placing a template directly at `admin/{EntityName}/index_live.html.twig` or `admin/{EntityName}/index.html.twig`
(without `views/`, or by short name) is **not** supported and is silently ignored:

```
❌ templates/bundles/KachnitelAdminBundle/admin/Product/index_live.html.twig
❌ templates/bundles/KachnitelAdminBundle/admin/User/index.html.twig
```

If you need a fully custom route instead, create your own controller that renders the `EntityList` component and
point to it with `#[AdminRoutes]`:

```php
// src/Controller/Admin/ProductController.php
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    #[Route('/admin/products', name: 'app_product_index')]
    public function index(): Response
    {
        return $this->render('admin/product/index.html.twig');
    }
}
```

```twig
{# templates/admin/product/index.html.twig #}
{% extends 'layout.html.twig' %}

{% block content %}
    <h1>Products</h1>
    {# Full functionality: search, filters, pagination, sorting #}
    <twig:K:Admin:EntityList dataSourceId="Product" />
{% endblock %}
```

```php
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminRoutes;

#[Admin(label: 'Products')]
#[AdminRoutes(['index' => 'app_product_index'])]
class Product { }
```

## Testing Your Overrides

### 1. Check Template Resolution

Use Symfony's debug command to verify which template is being used:

```bash
php bin/console debug:twig @KachnitelAdmin/types/datetime/_preview.html.twig
php bin/console debug:twig @KachnitelAdmin/admin/App/Entity/Product/views/show.html.twig
```

**Expected output when override exists:**
```
Matched File
------------
templates/bundles/KachnitelAdminBundle/types/datetime/_preview.html.twig

Overridden Files
----------------
vendor/kachnitel/admin-bundle/templates/types/datetime/_preview.html.twig
```

For a page override under `views/`, the command reports the file you created. If it reports "not found", the
convention path doesn't match (check the FQCN spelling and that the file is under `views/`) and the bundle default
is used.

### 2. Clear Cache

After creating or modifying override templates:

```bash
php bin/console cache:clear
```

### 3. Check for Syntax Errors

Validate your Twig syntax:

```bash
php bin/console lint:twig templates/bundles/KachnitelAdminBundle/
```

### 4. Verify Available Variables

Add debugging output to see what variables are available:

```twig
{# Temporary debugging #}
{{ dump(entity) }}
{{ dump(value) }}
{{ dump(property) }}
```

<details>
<summary><strong>Template Variables Reference</strong></summary>

### Property Templates (`types/**/_preview.html.twig`)

| Variable | Type | Description |
|----------|------|-------------|
| `value` | mixed | The property value to display |
| `entity` | object | The root entity object |
| `property` | string | The property name (e.g., 'email') |
| `cell` | bool\|null | True if rendering in table cell |

### Admin Page Templates (`admin/*.html.twig`)

| Variable | Type | Description |
|----------|------|-------------|
| `entity` | object | The entity being displayed/edited |
| `entityClass` | string | Fully-qualified class name |
| `entityShortClass` | string | Short class name (e.g., 'Product') |

See [Variables available](#variables-available) for the exact set each page receives.

### Component Templates (`components/*.html.twig`)

| Variable | Type | Description |
|----------|------|-------------|
| `this.entities` | array | Array of entities to display |
| `this.columns` | array | Column names to render |
| `this.search` | string | Current search query |
| `this.sortBy` | string | Current sort column |
| `this.sortDirection` | string | 'ASC' or 'DESC' |
| `this.page` | int | Current page number |
| `this.paginationInfo.totalPages` | int | Total number of pages (from `getPaginationInfo()`) |

</details>

## Best Practices

### ✅ DO:
- Copy the entire original template when overriding complex templates
- Use the template hierarchy for targeted customizations
- Use [page template overrides](#page-template-overrides) to change one entity's page instead of the global template
- Extend the bundle page and override only `content`, keeping the header and layout
- Test your overrides with various data types and edge cases
- Keep overrides minimal - only change what you need
- Document why you created the override (comment in template)

### ❌ DON'T:
- Create entity-specific admin page templates outside `views/` (not supported)
- Override templates without understanding the available variables
- Forget to preserve LiveComponent data attributes
- Remove the `{{ attributes }}` from LiveComponent templates
- Return more than a single root element in LiveComponent templates

## Need Help?

- Check the [CONFIGURATION.md](CONFIGURATION.md) for attribute-based configuration
- Review bundle templates in `vendor/kachnitel/admin-bundle/templates/`
- See [Symfony's template documentation](https://symfony.com/doc/current/templates.html)
