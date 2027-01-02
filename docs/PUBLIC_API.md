# Public API and Versioning

From 1.0 the bundle follows [Semantic Versioning](https://semver.org). Breaking changes to anything listed as public here arrive only in a major release.

## PHP

Every class, interface, trait and enum under `src/` that is **not** marked `@internal` is public, along with its public and protected members.

Everything marked `@internal` may change or disappear in any release.

Constructors of services that Symfony's container builds are not covered: autowire those services instead of calling `new`. The exceptions are `AbstractAdminController`, whose constructor your subclasses call, and the attribute classes.

## Configuration and attributes

- Keys under `kachnitel_admin` — see [Configuration](CONFIGURATION.md)
- Parameters of the `#[Admin]`, `#[AdminColumn]` and other attributes in `Kachnitel\AdminBundle\Attribute`

## Routes

Route names and their paths:

| Name | Path |
|------|------|
| `app_admin_dashboard` | `/admin` |
| `app_admin_entity_index` | `/admin/{entitySlug}` |
| `app_admin_entity_new` | `/admin/{entitySlug}/new` |
| `app_admin_entity_show` | `/admin/{entitySlug}/{id}` |
| `app_admin_entity_edit` | `/admin/{entitySlug}/{id}/edit` |
| `app_admin_entity_archive` | `/admin/{entitySlug}/{id}/archive` |
| `app_admin_entity_unarchive` | `/admin/{entitySlug}/{id}/unarchive` |
| `app_admin_entity_delete` | `/admin/{entitySlug}/{id}` (POST) |
| `app_admin_datasource_index` | `/admin/data/{dataSourceId}` |
| `app_admin_datasource_show` | `/admin/data/{dataSourceId}/{id}` |

## Twig

Functions:

- Routing and access: `admin_object_path`, `admin_entity_url`, `admin_collection_url`, `admin_route_accessible`, `admin_action_accessible`, `admin_can_perform_action`
- Entity data: `admin_get_entity_data`, `admin_get_entity_columns`, `admin_get_property_type`, `admin_get_association_type`, `admin_is_association`, `admin_is_collection`, `admin_entity_label`, `admin_real_class`, `admin_is_archived`
- Columns: `admin_column_attribute`, `admin_column_templates`, `admin_entity_column_templates`, `admin_field_component_name`, `admin_is_path_column`, `admin_path_cell`

- Theme: `admin_css`

Filters: `admin_get_route`, `admin_has_route`.

## Twig components

The component name and the listed props are public. A component's PHP class is internal unless it is public under the [PHP](#php) rule.

| Component | Props |
|-----------|-------|
| `K:Admin:EntityList` | `entityClass`, `entityShortClass`, `dataSourceId`, `repositoryMethod`, `itemsPerPage` |
| `K:Admin:EntityForm` | `entityClass`, `entityId`, `formTypeClass` |
| `K:Admin:EntityListEmbedded` | `entityShortClass`, `scope` (see [Collection Dialog](COLLECTION_DIALOG.md#embedding-a-scoped-list-yourself)) |

Forms dispatch the `toast.show` browser event after a save.

Other bundled components are implementation details of these.

## Templates

Public:

- Page templates in `admin/` (`index_live`, `show`, `edit`, `new`, `dashboard`, `datasource_index`, `datasource_show`, `base`) and the blocks they define
- The page override conventions and property template paths in [Template Overrides](TEMPLATE_OVERRIDES.md)
- `components/_Icon.html.twig`
- `templates/components/AdminAction/_ConfirmGuard.html.twig` - See [Batch Actions](BATCH_ACTIONS.md#confirmation-dialogs) for usage.

You can also override component templates and partials under `components/`, but their markup and the variables they receive may change in a minor release. Re-check such overrides when upgrading.

## Themes

Macro names are public. New macros may be added in minor releases: a theme that does not define one gets an empty string from `admin_css()`, so the element is unstyled but nothing breaks. Renaming or removing a macro is a breaking change. The CSS classes a macro returns and the surrounding HTML are not covered.

Custom themes should [extend a built-in theme](TEMPLATE_OVERRIDES.md#extending-a-built-in-theme), so that new macros match their styling.

## Front end and console

- Stimulus controllers of `@kachnitel/admin-bundle`: `batch-select`, `admin-inline-add`, `admin-collection-dialog` (their names, not their internals)
- Command names `admin:debug:filters` and `debug:datasource` (not their output)
