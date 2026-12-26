# Changelog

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
