# Translations

The bundle ships a Czech (`cs`) catalog. Without `symfony/translation` (or without a catalog for your locale) every string renders as its English source text.

## Domains

| Domain | Content | Where |
|--------|---------|-------|
| `KachnitelAdminBundle` | Bundle chrome: buttons, pagination, filters, flash and toast messages | `translations/KachnitelAdminBundle.<locale>.xlf` |
| `messages` (configurable) | Your labels: entity labels, column headers, filter labels/placeholders, `#[AdminAction]` labels, enum cases | your app catalog |

```yaml
kachnitel_admin:
    translation_domain: admin   # default: messages
```

Missing app translations return the literal, so existing apps are unchanged.

Enum cases implementing `TranslatableInterface` are translated through it; otherwise `displayValue()`/the case name is used.

## Overriding or adding a catalog

Put `translations/KachnitelAdminBundle.<locale>.xlf` (or `.yaml`) in your app; app files win over bundle files. To add a language, copy `KachnitelAdminBundle.cs.xlf` and translate the `<target>` elements.

## Id rules

- Ids are the English source string; no dotted keys, no `en` catalog.
- Ids must be **string literals** (guard test `TranslationCatalogTest` extracts them).
- Placeholders are `%name%`; no ICU or plural syntax. Wording avoids plurals (`Items (%count%)`).
- Ids that receive a `%count%` parameter must not start with `word:` — Symfony reads that as a plural-rule label and strips it (`Items: %count%` renders `5`).
- Every bundle template declares `{% trans_default_domain 'KachnitelAdminBundle' %}`.
- Translated strings are never stored in LiveProps; `saveError` keeps the source id and is translated on render.

## Known limitations

- **confirmMessage:** if an attribute overrides only the label of a bundle action that has a bundle `confirmMessage`, the confirm text is looked up in your app domain and stays English. Override `confirmMessage` too.
- **`/{_locale}` URL prefixes:** LiveComponent re-renders hit `/_components/...`, which carries no locale, so text may revert to the default locale after an update. Configure the UX live route prefix (`live_component.route_prefix`) to include `/{_locale}` or set the locale from the session/cookie in a request listener. Verify this in your app.

## Quality checks

```bash
composer phpunit -- --group=translations
```

The guard test enforces literal ids, domain directives and `cs` parity. Run `bin/console lint:xliff translations/` from a host app to validate the XLIFF syntax (the bundle has no console of its own).

```bash
```
