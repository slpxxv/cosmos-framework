# Changelog

## 0.2.0 (unreleased)

Before updating: run `php artisan cosmos:upgrade` (new database indexes and the `translations` table), then `php artisan optimize` in production. Pruning needs the Laravel scheduler (`schedule:run`).

- Admin grids build their columns once per request instead of once per row.
- The page cache reads tag versions in one query, and the generations of the core cache types in one query. Admin paths no longer look up the page cache.
- Tracking parameters (`utm_*`, `gclid`, `fbclid` and others) no longer make separate copies of a page with the Blade renderer; set `cosmos.page_cache.ignored_parameters` to change the list, `[]` to turn it off. A page that prints such a parameter is not shared.
- New command `cosmos:cache:prune`, scheduled daily (`cosmos_cache_prune` in `cosmos.schedule`) and run by `cosmos:upgrade`. It deletes expired and flushed entries of a database or file cache store. Cached entries other than pages now expire after 30 days.
- Resized images are made on upload and, for older files, by their own request (`/media-variant/{media}/{width}`), no longer while a page is rendered.
- `EloquentMediaRepository::findMany()`; the image block accepts a `media` argument.
- `cosmos:module:cache` caches module manifests for web requests and is part of `php artisan optimize`. Files in `etc/` are looked for once per request.
- New indexes on `url_rewrites.redirect_to`, `admin_users.role_id` and `admin_users.last_login_at`.
- Settings are saved with one read and one write.
- The admin menu is built once per request.
- A visitor without a session who gets "not found" or a redirect from URL rewrites no longer leaves a stored session.
- Own pages for errors 403, 404, 419, 429, 500 and 503 on the storefront and in the administration: standalone, `noindex`, in the colours of the theme, overridable by a theme or by `resources/views/errors`. The 500 and 503 pages need no database, cache or built assets. A message passed to `abort()` is not printed on them.
- With the React renderer, an error during an Inertia visit is shown as a page of the application, not in a dialog.
- With the React renderer, a form sent after the session expired or over the rate limit leads back to its page with the message in `errors.form`, instead of replacing the page.
- The administration is denser and plainer: compact tables with column lines, small radii, the title and actions of a page stay in sight, unsaved changes are docked at the bottom, and Ctrl/⌘ S saves the form.
- Admin sign-in, password and e-mail template forms show validation errors under the fields.
- A visitor without a session who gets one of these pages leaves no stored session, and a server error reads no visitor segments or private data.
- Polish translation of the administration, the error pages, the e-mails and the validation messages of Laravel.
- New module `Cosmos_Translation`: *System → Configuration → Translations* changes the text of any phrase in any language, over the translation files. It has its own permission and a new cache type, `translations`.
- Messages of broken rules (users, roles, URL rewrites, media, e-mail templates) and the names of cache types are translated. The exceptions of these rules extend `TranslatableException`; create them with `because()`.
- New layout of the administration: a rail of sections with a column of their pages, a top bar with breadcrumbs, search, a link to the site and the account menu, and one drawer with both levels on phones. Lists, forms and settings are restyled.
- The menu is regrouped. Users and roles are under *Access*; the settings sections, translations, URL rewrites (shown as *Redirects* in Polish) and e-mail templates under *Settings*; cache and modules under *System*. Items that modules put under `Cosmos_Backend::system_configuration`, `system_tools`, `system_permissions` or `Cosmos_Media::content` are still shown. Those under `system_configuration` and `system_permissions` no longer need the *System* permission, only their own.
- Settings sections are pages of the menu, without tabs. The bar with *Discard* and *Save* replaces the *Save settings* button of the page and stays after a validation error. A theme that overrides the settings templates has to follow; `Cosmos_Config::tabs` and `Cosmos\Config\UI\Block\Tabs` are removed, and `Cosmos\Backend\UI\Block\Menu::getItems()` and `getGroups()` are replaced by `getSections()`.
- New `MenuProvider` and `route_parameters` in `etc/menu.php`.

## 0.1.1 (2026-12-26)

Before updating: the `intl` PHP extension is now required.

- A database error no longer leaves the default settings stored in the cache. Clear the cache after updating.
- Admin grids ignore query parameters sent as arrays instead of failing with error 500.
- Grid search and column filters ignore letter case on PostgreSQL and treat `%` and `_` literally.
- The user form and `cosmos:admin:create` apply the `Password::defaults()` rules.
- The Orbit theme footer no longer shows the theme name.
- Better contrast of secondary text in the admin area.
- `ext-intl` is required, `ext-gd` is suggested.

## 0.1.0 (2026-12-21)

- Laravel 13 application with a module system (DDD), themes with inheritance and JSON layouts.
- Admin area: users, roles and ACL, settings, cache, password reset, e-mail templates.
- Frontend: Blade, or Inertia + React with SSR.
- Full page cache with segments and tags, friendly URLs, media, sitemap, robots, canonical.
- Module scheduled tasks and tools for package authors.
- MIT license.

Customers are in a separate package, `slpxxv/cosmos-customer`; CMS pages and blocks in `slpxxv/cosmos-cms`.
