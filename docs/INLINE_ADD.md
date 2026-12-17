# Inline Entity Creation

The admin bundle renders a **"+ Add"** button next to EntityType autocomplete fields in edit and new forms. This opens a modal dialog allowing users to create the related entity without leaving the current form. Upon saving, the dialog closes and the new entity is automatically selected.

---

## How It Works

1. `DoctrineFormTypeMapper` adds `data-admin-entity-class` to the field configuration.
2. The `admin_compact` theme renders the `K:Admin:EntityType:AddButton` component.
3. The button only appears if the user has `ADMIN_NEW` permission for the target entity.
4. Clicking it opens a native `<dialog>` containing the `K:Admin:EntityType:InlineForm` LiveComponent.
5. Submitting the form successfully fires the `admin:inline:entity:saved` browser event.
6. The `admin-inline-add` Stimulus controller closes the dialog and auto-selects the new entity in the parent field.

```text
Order edit form
  └── category field (EntityType autocomplete)
        └── [+ Category] button
              └── <dialog>
                    └── K:Admin:EntityType:InlineForm (for Category)

```

---

## Styling

The dialog uses the active CSS theme's macros (`dialog()`, `dialog_header()`, `dialog_title()`, `dialog_body()`). To restyle the dialog entirely, override these macros in your theme file.

To darken the browser's default `<dialog>` backdrop, add this to your CSS. The `admin-inline-dialog` class is already applied to this dialog and to the [collection dialog](COLLECTION_DIALOG.md#styling), so one rule covers both:

```css
.admin-inline-dialog::backdrop {
    background: rgba(0, 0, 0, .45);
}

```

---

## Asset Setup

The `admin-inline-add` controller is part of the `@kachnitel/admin-bundle` package.

### AssetMapper

Manually add the entry to your project's `assets/controllers.json` unless you use Symfony Flex's auto-import feature:

```json
{
    "controllers": {
        "@kachnitel/admin-bundle": {
            "admin-inline-add": {
                "enabled": true,
                "fetch": "eager"
            }
        }
    }
}

```

Clear the cache to regenerate the importmap:

```bash
php bin/console cache:clear

```

### Webpack Encore

Import and register the controller directly in `assets/app.js`:

```javascript
import AdminInlineAddController from '../vendor/kachnitel/admin-bundle/assets/controllers/admin-inline-add_controller.js';
application.register('admin-inline-add', AdminInlineAddController);
```

---

## Permissions

The button requires `ADMIN_NEW` access for the related entity.

```php
#[Admin(permissions: ['new' => 'ROLE_EDITOR'])]
class Category {}
```

---

## Label Used for Auto-Select

The newly created option's display label uses the same resolver as breadcrumbs, show/edit titles and collection items (`EntityHelper::getEntityLabel()`), in this order:

1. `getLabel()` / public `$label`
2. `getName()` / public `$name`
3. `getTitle()` / public `$title`
4. `getValue()` / public `$value`
5. `__toString()`
6. `#id` (`getId()` / public `$id`)
7. Short class name (last resort)

A candidate that is missing, empty, null, not stringable, or throws is skipped.

---

## Form Type Resolution

The dialog determines which form type to use based on the following priority:

| Priority | Condition | Form type used |
| --- | --- | --- |
| 1 | `#[Admin(formType: Class)]` | Custom form type class |
| 2 | Default | `DynamicEntityFormType` (auto-generated) |

---

## Form ID Uniqueness

The dialog creates its form using an FQCN-derived name (e.g., `inline_app_entity_category`). This prevents HTML `id` attribute collisions with parent forms or other simultaneously open dialogs.

---

## OneToMany Fields

OneToMany associations appear in the inline dialog via `LiveCollectionType` when using the auto-generated form. If you encounter issues with add/remove row controls (as this edge-case is untested), use a custom form type or exclude the association from the inline form:

```php
class OrderLine {
    #[ORM\OneToMany(...)]
    #[AdminColumn(editable: false)]
    private Collection $attachments;
}
```

---

## Disabling the Inline-Add Button

* **Per field:** Set `#[AdminColumn(editable: false)]` on the specific property.
* **Per entity:** Restrict the `new` permission to a role no user holds, or override `EntityTypeAddButton.html.twig` to return empty for that entity.

---

## Running Tests

```bash
# All inline-add feature tests
composer phpunit -- --group=inline-add
```
