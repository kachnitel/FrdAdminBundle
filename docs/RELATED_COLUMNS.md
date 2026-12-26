# Related columns

List a property of a related entity by naming its path:

```php
#[Admin(columns: ['id', 'product', 'order.status'])]
class LineItem {}
```

The column sorts, filters and is globally searched like the entity's own. The filter
comes from the target property, including its `#[ColumnFilter]` settings, and
`filterableColumns` and column visibility use the path as the column name.

## Rules

- Only to-one associations can be traversed.
- Paths into entities with `enableObjectAuth: true` are rejected.
- Every segment is checked against `#[ColumnPermission]`.
- Related columns are never editable inline.
- A path ending in a relation (`order.customer`) can be filtered, not sorted.

## Loading

The relations a page reads are loaded in one extra query, whatever the page size.
It runs separately from the list query, so a custom `repositoryMethod` is unaffected.
Entities with a composite identifier are lazy-loaded instead.

## Cell templates

The first template that exists wins:

1. `#[AdminCustomColumn(name: 'order.status')]` on `LineItem`. It receives the
   `LineItem` as `entity` and `value: null`. Set `sortField: 'order.status'` to keep
   sorting, filtering and search.
2. `types/App/Entity/LineItem/order.status.html.twig`
3. `#[AdminCustomColumn(name: 'status')]` on `Order`
4. `types/App/Entity/Order/status.html.twig`
5. `types/{type}/_preview.html.twig`
6. `types/_preview.html.twig`

Templates 2 to 6 receive the `Order` as `entity` and `status` as `property`.
Place overrides in `templates/bundles/KachnitelAdminBundle/`.
