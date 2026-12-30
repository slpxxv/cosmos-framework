# cosmos-framework

Core of [Cosmos](https://github.com/slpxxv/cosmos): module system, themes, JSON layouts, admin area, settings, users and ACL on Laravel 13 (PHP 8.4).

To build an application, start from the skeleton:

```bash
composer create-project slpxxv/cosmos myapp
```

## Error pages

Errors 403, 404, 419, 429, 500 and 503 have their own page, one for the storefront and one for the administration (any address under `cosmos.admin_path`). It is a whole document with inline styles, without header, footer or menu, marked `noindex`. JSON responses stay as Laravel makes them, and with `APP_DEBUG=true` an unhandled exception still shows the debug screen.

To change a page, add a file to a theme (`themes/{frontend|admin}/Vendor/name/`); the usual theme inheritance applies:

| File in the theme | Changes |
| --- | --- |
| `Cosmos_Theme/web/css/error-theme.css` | colours and fonts (the `--error-*` variables) |
| `Cosmos_Theme/web/css/error.css` | layout |
| `Cosmos_Theme/templates/error/content.blade.php` | what every error shows |
| `Cosmos_Theme/templates/error/404.blade.php` | what one error shows; used before `content`, also when it comes from a parent theme |
| `Cosmos_Theme/templates/error/page.blade.php` | the whole document |

The templates receive `$status`, `$title`, `$message`, `$actions` (`label` and `url`), `$area` and `$exception` (may be null). A theme that changes the colours of the site has to change `error-theme.css` too: the error page does not load the stylesheets of the theme.

A view of the application, `resources/views/errors/{status}.blade.php`, comes before all of these, as in any Laravel application.

The pages for 500 and 503 have to show when something is broken, so keep their templates free of database queries, cache and built assets. Without a cache the default theme is used. A theme template that fails is replaced by the one of the framework. `php artisan down --render="errors::503"` renders the maintenance page in advance.

## Admin layout

The menu has two levels: a dark rail of sections (Dashboard, Content, Access, Settings, System) and a column with the pages of the current one. The top bar holds the breadcrumbs, the palette (Cmd/Ctrl+K), a link to the site and the account. On a narrow screen both levels are one drawer. Every settings section is a page of its own under *Settings*; the bar with *Discard* and *Save* appears after a change.

A module adds to the menu in `etc/menu.php`:

```php
return [
    // A section of the rail; its icon is a symbol i-{icon} of Cosmos_Backend::page/icons
    'Acme_Shop::shop' => ['title' => 'Shop', 'icon' => 'box', 'sort' => 50],
    // A page in the second column
    'Acme_Shop::orders' => ['title' => 'Orders', 'parent' => 'Acme_Shop::shop', 'route' => 'admin.orders.index'],
];
```

An item without a route between the two is a caption over its pages. `acl` names the permission of an item and is its id by default; `null` leaves it to the items under it. An item is shown when its role may open it and everything above it.

| Parent | Where its items appear |
| --- | --- |
| `Cosmos_Media::content` | Content |
| `Cosmos_Backend::access` | Access |
| `Cosmos_Backend::system_configuration` | Settings, under *Configuration* (settings sections are listed here by themselves) |
| `Cosmos_Backend::settings_site` | Settings, under *Site* |
| `Cosmos_Backend::settings_mail` | Settings, under *Mail* |
| `Cosmos_Backend::system` | System |
| `Cosmos_Backend::system_permissions`, `system_tools` | Access under *Permissions*, System under *Tools* (the groups of 0.1) |

Items known only at run time come from a class that implements `Cosmos\Backend\Application\Menu\MenuProvider`, named as `provider` of an item.

## Translations

The source language is English: a text is written in English and passed through `__()` or `trans_choice()` (`{"$t": "..."}` in a layout file). The framework ships Polish. The other languages of the *Language* setting show English until they are translated.

- A module keeps its texts in `i18n/{locale}.json`, the application in `lang/{locale}.json`; the application wins.
- The site language is *Settings → General → Locale*; an administrator can choose another one for the panel in the user form.
- *Settings → Translations* (permission `Cosmos_Translation::translations`) lists the phrases of a language, with a search and a filter of missing ones. A text saved there replaces the one of the files, also for the messages of Laravel such as `validation.required`, and *Restore original* removes it. Saving flushes the `translations` and `page` caches.
- Saved texts are read with one query per language and request, then cached. When the database or the cache is down, error pages use the files.
- The list finds phrases written out in modules, themes, `app/` and `resources/views`, and labels declared in `etc/`. A text put together at run time is not found.
- A rule shown to the user is thrown as a `TranslatableException` with `because('Page :name exists.', ['name' => $name])`: the log keeps English, `Messages::exception()` shows it translated.
- A React component has no translation helper: give it translated texts as props.

## Development

```bash
composer install
npm install
npx playwright install chromium

composer check   # Pint, Rector, Larastan, PHPUnit
npm run check    # Biome, TypeScript, Playwright with axe
```

`composer refactor`, `vendor/bin/pint --blade` and `npm run lint:fix` apply the automatic fixes.
