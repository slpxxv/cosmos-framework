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

## Development

```bash
composer install
npm install
npx playwright install chromium

composer check   # Pint, Rector, Larastan, PHPUnit
npm run check    # Biome, TypeScript, Playwright with axe
```

`composer refactor`, `vendor/bin/pint --blade` and `npm run lint:fix` apply the automatic fixes.
