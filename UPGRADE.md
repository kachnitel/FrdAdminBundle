# Upgrade Guide

Migration paths for significant changes. What counts as a breaking change is defined in [Public API and Versioning](docs/PUBLIC_API.md).

## Table of Contents

- [General Policy](#general-policy)
- [Upgrading](#upgrading)
- [Breaking Changes](#breaking-changes)

## General Policy

<details>
<summary>Pre 1.0</summary>

Until 1.0 is released:

- **Minor version bumps** (`0.x` → `0.y`) may include breaking changes. Read the [CHANGELOG](CHANGELOG.md) before upgrading.
- **Patch releases** (`0.x.y` → `0.x.z`) are safe — only bug fixes and documentation.
- Doctrine ORM 3.5+, PHP 8.4+, Symfony 7.4+/8.x required.

</details>

From 1.0:

- **Major releases** may break the [public API](docs/PUBLIC_API.md). Each break is listed here.
- **Minor releases** add features without breaking the public API.
- **Patch releases** contain bug fixes and documentation.
- A security fix may change behaviour in a minor or patch release; the CHANGELOG says so.
- Requires Doctrine ORM 3.5+, PHP 8.4+, Symfony 7.4+/8.x.

The entries below marked `0.x` describe changes made before 1.0.

## Upgrading

```bash
composer update kachnitel/admin-bundle
php bin/console cache:clear
```

Check the CHANGELOG for your version. If breaking changes are listed, see "Breaking Changes" below.

## Breaking Changes

### `enableBatchActions: false` now hides every batch action (0.22 → 0.23)

In 0.22, configured batch actions (`#[AdminAction]`, archive, custom providers) were
shown whatever `enableBatchActions` said. The setting now has three states:

| `enableBatchActions` | Built-in **Delete Selected** | Configured actions |
|----------------------|------------------------------|--------------------|
| not set (default)    | no                           | shown              |
| `true`               | yes                          | shown              |
| `false`              | no                           | hidden             |

**Action:**
- Remove `enableBatchActions: false` from entities that should keep their configured actions.
- Add it to entities that should offer none. This matters if you set the global
  `kachnitel_admin.archive.expression`, which puts **Archive Selected** on every matching entity.

Actions a custom data source returns from `getBatchActions()` are not affected.

### Data sources can no longer override an entity (0.22 → 0.23)

A custom or provided data source whose identifier is the short name of an `#[Admin]`
entity used to replace that entity's list. Only part of the bundle honoured this, so the
list could break. `DataSourceRegistry` now throws a `LogicException` instead.

**Action:** Return a different value from `getIdentifier()` and address the list with
`dataSourceId`. Move its `data/{ShortName}/` column templates to the new identifier.
The source's pages are then at `/admin/data/{identifier}`, while `/admin/{entitySlug}`
shows the entity again.

A list addressed by `entityClass`/`entityShortClass` now also throws if it finds a
non-Doctrine source of that name. Use `dataSourceId` for those lists.
### UUID and ULID identifiers (0.22 → 0.23)

Entity IDs may now be single-column integers, UUIDs or ULIDs. To allow that,
ID types are wider, and PHP does not let a subclass keep the narrower one.

| Your code | Change |
|---|---|
| Overrides `doShow()`, `doEdit()` or `doDeleteEntity()` | `int $id` → `int\|string $id` |
| Overrides `GenericAdminController::show()`, `edit()`, `delete()`, `archive()`, `unarchive()` | `int $id` → `int\|string $id` |
| Overrides `EntityList::editRow()` | `int $id` → `int\|string $id` |
| Redeclares `EntityList::$editingRowId` or `AdminEntityForm::$entityId` | `?int` → `mixed` |
| Uses `AdminFormSaveTrait` with its own `?int $entityId` | `mixed`, only needed for UUID/ULID entities |

Integer entities still receive `int` values. Inline editing of UUID/ULID
entities also needs a `kachnitel/entity-components-bundle` release that supports
them; its `AbstractEditableField::$entityId` and `RelationshipField::$selectedId`
are now `mixed`.

**Action:** Update the declarations listed above.

### Extracting Packages (0.8 → 0.12)

Several internal packages were extracted into standalone repositories with their own release cycles:

| Moved | Repository | Namespace Change |
|-------|-----------|---------|
| Form auto-generation engine | [`kachnitel/dynamic-form-bundle`](https://github.com/kachnitel/dynamic-form-bundle) | `Kachnitel\AdminBundle\Form\DynamicEntityFormType` → `Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType` |
| Data source contracts | [`kachnitel/datasource-contracts`](https://github.com/kachnitel/datasource-contracts) | `Kachnitel\AdminBundle\ValueObject\ColumnGroup` → `Kachnitel\DataSourceContracts\ColumnGroup`; `DataSourceInterface` etc. moved similarly |

**Action:** If you implemented custom `DataSourceInterface`, used `DynamicEntityFormType` directly, or referenced value objects from the bundle's `ValueObject\` namespace, update the namespace references. The admin bundle includes these packages as composer dependencies automatically.

### Native Symfony Expression Language (0.12 → 0.13)

The internal expression evaluator no longer depends on
`kachnitel/entity-expression-language`. It now uses Symfony's native
`ExpressionLanguage` component. Expressions that access entity state must use
public properties or explicit method calls, for example:

```text
item.getStatus() == "pending"
item.isArchived()
```

Property-style access to private entity properties, such as `item.status`, is
not supported by Symfony's native evaluator. Update custom row-action,
editability, and archive expressions to call the entity's getter or boolean
accessor directly.

### `EntityListBatchService::batchDelete()` now returns an array (0.13 → 0.14)

Added as part of object-level authorization ([Object-Level Authorization
guide](OBJECT_AUTHORIZATION.md)): `batchDelete()` skips entities the current
user isn't authorized to delete (via `#[Admin(enableObjectAuth: true)]`
and a supporting voter) rather than aborting the whole batch, and needs a way
to tell the caller which IDs actually went through so `DeleteButton` can
leave denied rows selected instead of silently reporting them as deleted.

```diff
- public function batchDelete(...): void
+ public function batchDelete(...): array // IDs actually removed
```

**Action:** If you call `EntityListBatchService::batchDelete()` directly
(rather than through the bundle's own `DeleteButton` component, which already
handles this), update any code that relied on the old `void` return type.
The method's behaviour for IDs it can't resolve to an entity is unchanged —
those were already silently skipped before this release.

### New: object-level authorization is opt-in and requires a voter (0.13 → 0.14)

Not itself breaking — every entity defaults to
`#[Admin(enableObjectAuth: false)]`, matching current behaviour exactly.
But if you do turn it on for an entity, you must also register a Symfony
voter whose `supports()` accepts that entity instance as subject, or every
show/edit/new/delete/archive for it will start returning 403. See
[Object-Level Authorization](OBJECT_AUTHORIZATION.md) before enabling this
flag on any entity.

### `RowActionRuntime` constructor refactored (0.13 → 0.14)

`RowActionRuntime::__construct()` now accepts only `RowActionRegistry` and
`RowActionVisibilityChecker`. The previous `AdminRouteRuntime`, expression
language, authorization checker, service locator, logger, and `$debug`
arguments were moved to `RowActionVisibilityChecker`.

**Action:** Remove custom `services.yaml` bindings for those old arguments
from `RowActionRuntime`. The `$debug` binding belongs to
`RowActionVisibilityChecker` instead.

### `AbstractAdminController` constructor requires authorization checker (0.13 → 0.14)

`AbstractAdminController::__construct()` now requires an
`ObjectAuthorizationChecker` in addition to the entity manager:

```diff
- public function __construct(EntityManagerInterface $em)
+ public function __construct(EntityManagerInterface $em, ObjectAuthorizationChecker $objectAuthChecker)
```

`GenericAdminController` also accepts and forwards this dependency to its
parent constructor.

**Action:** Update custom controllers extending `AbstractAdminController` to
accept and pass an `ObjectAuthorizationChecker` when calling
`parent::__construct()`. Update test doubles and other code that instantiates
these controllers with `new` in the same way.

### AbstractAdminController test doubles require authorization setup (0.13 → 0.14)

`AbstractAdminController` and `GenericAdminController` test doubles or other
instances created with `new` are not built by Symfony's service container.
They must therefore receive an `ObjectAuthorizationChecker` explicitly in
their constructor before show, edit, delete, or archive methods are exercised.

**Action:** Pass an authorization checker to the constructor, for example
`new PermissiveObjectAuthorizationChecker()` in a test double.

### Symfony 6.4 support removed (0.13 → 0.14)

Symfony 6.4 is no longer supported. The dynamic form bundle now requires
Symfony UX Autocomplete 3, which requires Symfony 7.4 or later.

### Custom themes must define `dialog_wide()` (0.14 → 0.15)

The collection dialog (`#[AdminColumn(collectionDialog: true)]`) now renders with the theme's dialog macros instead of inline styles, using a new `dialog_wide()` macro for the larger embedded list. The bundled Bootstrap and Tailwind themes define it.

**Action:** If you maintain a custom theme (`kachnitel_admin.theme`), add a `dialog_wide()` macro — typically `dialog()` with a larger max-width. Without it, any page rendering a collection dialog column fails with an undefined-macro error.

### Collection links and the index page are scoped (0.14 → 0.15)

Introduced with the [collection dialog](docs/COLLECTION_DIALOG.md).
`admin_collection_url()` now links to the target's index with a collection scope
(`?collection=Owner:id:property`) instead of a `columnFilters` entry. The index page
passes that scope to `EntityList`, so the link lists exactly the rows the dialog shows —
including for unidirectional ManyToMany, which previously linked to the unfiltered list.

**1. `GenericAdminController::index()` takes the request**

```diff
- public function index(string $entitySlug): Response
+ public function index(Request $request, string $entitySlug): Response
```

**Action:** If you override `index()` or call it directly, add the `Request $request`
argument first. Test doubles that call `$controller->index('slug')` need
`$controller->index(new Request(), 'slug')`.

**2. Overridden `admin/index_live.html.twig` must forward `scope`**

The controller passes a `scope` variable (empty array when unscoped) to the template.

**Action:** If you override `@KachnitelAdmin/admin/index_live.html.twig`, pass it on —
otherwise `admin_collection_url()` links silently open the full, unscoped list:

```diff
  <twig:K:Admin:EntityList
      :entityShortClass="entityShortClass"
+     :scope="scope|default([])"
  />
```

The bundled template also renders a "Lines of Order #12 ✕" banner for a scoped list;
copy it if you want the same cue.

**3. `AdminEntityUrlRuntime` no longer takes `$filterabilityService`**

**Action:** Remove the `$filterabilityService` binding from any custom
`services.yaml` definition of `AdminEntityUrlRuntime`, and drop it from code that
constructs the runtime with named arguments.

**4. `admin_collection_url()` output changed**

- URLs now contain `collection=Owner:id:property` instead of `columnFilters[...]`.
  Update code or tests that assert the old URL shape. Previously generated
  `columnFilters` URLs (bookmarks) keep working.
- It returns `null` when the owner entity has no `#[Admin]` attribute or has no id yet
  (the scope cannot be authorized for it). Guard with `{% if url %}` as before.
- The debug-mode `LogicException` for `#[ColumnFilter(enabled: false)]` on the inverse
  field is gone, and `PropertyFilterabilityService` has been removed (its only caller was
  this function). Drop any references to it.

**5. `EntityList` requires a `CollectionScopeResolver`**

`EntityList::__construct()` takes a new last argument, `CollectionScopeResolver $scopeResolver`.

**Action:** If you extend `EntityList` and override its constructor, or instantiate it with `new` (for example in tests), pass a `CollectionScopeResolver`. Autowired services need no change.

**6. Filter and batch-action events are scoped to their list**

Filters and batch actions now `emitUp()` to the component name of the list that rendered them, so lists embedded in a collection dialog no longer update the outer list. The bundled templates pass a new `listComponent` prop.

**Action:** If you override `ColumnFilter.html.twig`, a `ColumnFilter/_*.html.twig` partial, or the `EntityList/_BatchActionsBar` / `_BatchActionButton` templates, pass `listComponent` on to the filter and batch components. Custom filter or batch components should `use EmitsToListTrait` (`BatchActionTrait` already does). Without `listComponent` the old broadcast behavior is kept.

**7. `EntityListQueryService::executeQuery()` / `buildQuery()` gained parameters**

Both take two optional trailing parameters, `?string $scopeDqlCondition = null` and
`array $scopeParameters = []`.

**Action:** Callers need no change. Subclasses overriding either method must add the
two parameters to stay signature-compatible.

### Column permission dependencies are required (0.15 → 0.16)

`AdminEditabilityResolver`, `AdminColumnEditabilityResolver` and
`AdminEntityDataRuntime` now require `ColumnPermissionService` in their
constructors. The bundle's service container wires these automatically. Update
any direct instantiations and custom service definitions to pass the service.

Requires `kachnitel/dynamic-form-bundle` `^0.2.0`: generated-form enforcement of
`#[ColumnPermission]` uses its `FieldEditabilityResolverInterface::isReadOnly()`.
Custom resolvers implementing that interface must add `isReadOnly()` (return
`false` to keep current behaviour).

### `excludeColumns` now applies to the show page and generated forms (0.18 → 0.19)

Properties listed in `#[Admin(excludeColumns: [...])]` are no longer added to the
auto-generated New/Edit form. Previously they were only hidden from the list, and their
values (including password hashes) were still sent to the browser by the form. This also
applies to rows of that entity edited inside a parent's collection field. Properties marked
`#[AdminColumn(editable: true)]` stay on the form, and `columns` does not affect it.

They are also no longer shown on the show page, even when marked `editable: true`, and
`admin_get_entity_data()` / `admin_get_entity_columns()` no longer return them, which
affects custom templates that use these functions.

**Action:** If you relied on editing an excluded property on the form, mark it
`#[AdminColumn(editable: true)]`. If an excluded property is required, give it a
default value or set it in your own code, otherwise creating a new entity fails.

### `#[ColumnPermission('ROLE_X')]` string form removed (0.18 → 0.19)

The single-string constructor argument, deprecated since 0.6.0, is gone. `ColumnPermission` now accepts an array only; passing a string throws a `TypeError`.

```diff
- #[ColumnPermission('ROLE_HR')]
+ #[ColumnPermission([AdminEntityVoter::ADMIN_SHOW => 'ROLE_HR'])]
```

**Action:** Replace every `#[ColumnPermission('ROLE_X')]` with `#[ColumnPermission([AdminEntityVoter::ADMIN_SHOW => 'ROLE_X'])]`. Find usages with `grep -rn "ColumnPermission('" src/`.

### `repositoryMethod` is applied again and fails closed (0.18 -> 0.19)

Since 0.2.0, `EntityList::$repositoryMethod` was silently ignored: lists used the default
`createQueryBuilder('e')`, so a method meant to restrict rows had no effect. It is applied again.

It also no longer falls back silently:

- A `repositoryMethod` that does not exist on the entity's repository throws a `LogicException`.
- A `repositoryMethod` on a non-Doctrine data source throws a `LogicException`.

**Action:** If you pass `repositoryMethod`, confirm the method exists and returns a `QueryBuilder` with
root alias `e`. Lists that were unintentionally showing every row will now show the restricted set.

### Global search covers only listed columns (0.19 → 0.20)

String and text fields hidden by `columns` or `excludeColumns` are no longer searched. List a field (or use it as a custom column's `sortField`) to keep it searchable. `%` and `_` in the search term are now literal.

Collections marked `excludeFromGlobalSearch: false` are now actually searched.

Listed to-one relations are now searched, and a multi-word term matches when every word is found, not only as one phrase.

### `route_prefix` and `enable_generic_controller` removed (0.19 → 0.20)

`enable_generic_controller` had no effect. `route_prefix` changed only some
redirects and breadcrumbs, while the routes themselves stayed `app_admin_entity_*`.

**Action:** Delete both keys from `config/packages/kachnitel_admin.yaml`; the
container no longer compiles if either is set. If you subclass
`GenericAdminController`, remove the `$routePrefix` constructor argument.

### `AdminCustomColumn::$sortable` replaced by `$sortField` (0.19.1 → 0.19.2)

A custom column is now sorted, filtered and searched through an explicit field.

**Action:** Replace `sortable: true` with `sortField: '<field>'` and remove
`sortable: false`. A custom column that overrides a real property and has no
`sortField` also loses that property's filter; add `sortField` to keep it.

### Custom data sources support opt-in batch actions (0.21 → 0.22)

Custom data sources can now declare and execute batch actions through
`BatchActionDataSourceInterface`. `DoctrineDataSource` implements the interface
and keeps the built-in delete action.

```diff
+ use Kachnitel\AdminBundle\DataSource\BatchActionDataSourceInterface;
+ use Kachnitel\AdminBundle\DataSource\BatchDeleteActionTrait;
+
+ final class ApiDataSource implements BatchActionDataSourceInterface
+ {
+     use BatchDeleteActionTrait;
+
+     public function executeBatchAction(string $name, array $items): array
+     {
+         // Return only the IDs that were actually affected.
+     }
+ }
```

`executeBatchAction()` receives existing, authorized items keyed by ID and must
return the IDs it affected. IDs that are missing or absent from the returned list
remain selected. For additional actions, return `BatchAction` objects from
`getBatchActions()` and handle their names in `executeBatchAction()`.

A `delete` entry is the only signal for batch delete: `supportsAction('batch_delete')`
is no longer read, and `EntityList::supportsBatchActions()` is removed (use
`canBatchDelete()` or `canBatchSelect()`).

**Action:** Implement `BatchActionDataSourceInterface` only if the data source
provides batch operations. A read-only or otherwise unsupported custom data source
needs no change. If you override `EntityList/_BatchActionsBar.html.twig`, pass
`showDelete`, `dataSourceActions`, and `dataSourceId` when rendering the bar;
otherwise delete and data-source actions may not appear. See the
[DataSource guide](docs/DATASOURCE.md#batch-actions) for examples.

### Entity data routes redirect to entity routes (0.21 → 0.22)

`/admin/data/{ShortName}` checked only `required_role`, ignoring the entity's `permissions`
and `enableObjectAuth`. It now redirects to `/admin/{entitySlug}`, and `/{id}` likewise.

**Action:** Move any `admin/data/{ShortName}/views/` template overrides to the entity's
template paths. Non-integer ids on these URLs now return 404, as entity routes require integers.

### `AdminEntityVoter` constructor arguments are all required (0.21 → 0.22)

`$entityNamespace` and `$decisionManager` lost their defaults, and `$dataSourceRegistry`
was added. Without a decision manager the voter used to compare token role names itself.

**Action:** None if the container builds the voter. If you subclass or instantiate it,
pass all five arguments.

### Expressions reading a missing property now fail (0.21 → 0.22)

A missing property or array key used to read as `null`, so a mistyped
`entity.statuz != "archived"` was true. It now counts as a failed expression:
an exception in debug mode, otherwise a logged warning and `false`. Call getters
(`entity.getStatus()`) instead.

## No Action Needed

The following are **not** breaking changes, just clarifications:

- `#[Admin]` attributes on entities are optional — omit to exclude from admin
- `enableInlineEdit` does **not** affect the New/Edit form, only list-view row editing
- `dataSourceId`-only (no `entityClass`) silently disables archive toggling, inline editing, and `#[ColumnPermission]` — use `entityClass` for full functionality

---

## Getting Help

- Check the [CHANGELOG](CHANGELOG.md) for detailed breaking change notes
- Review relevant feature guides (e.g., [Forms](FORMS.md), [Inline Editing](INLINE_EDIT.md))
- Open an issue if you hit a migration blocker
