---
name: extend-cosmos
description: Recipes for adding to Cosmos - a module, admin grid or form, setting, ACL and menu entry, e-mail, scheduled task, sitemap entry, friendly URL, cached page, segment or React component. Use before writing any new feature in this repository.
---

# Extending Cosmos

Copy the closest existing implementation; do not invent a new pattern. Declarations in `etc/` of all enabled modules are merged in `module.json` `sequence` order.

## New module

Core module: `modules/Cosmos/<Name>/module.json`; project module: `modules/<Vendor>/<Name>` (`name`, `version`, `description`, `sequence`, `providers`). `modules/Cosmos/UrlRewrite` is a complete small example: entity, repository, use case, migration, admin grid and form, ACL, menu, tests. Package: see `MakeModuleCommand --package`.

| To add | Declare in | Copy from |
|---|---|---|
| Interface binding | `etc/di.php` | `UrlRewrite/etc/di.php` |
| Admin route | `routes/admin.php` with `acl:` middleware | `UrlRewrite/routes/admin.php` |
| Permission, menu entry | `etc/acl.php`, `etc/menu.php` | `UrlRewrite/etc/` |
| Admin list | `UI/Grid` + layout JSON | `UrlRewrite/UI/Grid`, `view/admin/layout/admin_url_rewrites_index.json` |
| Admin form | `UI/Form` (`FormDefinition`) | `UrlRewrite/UI/Form`, its controller and edit layout |
| Column / field in another module's screen | `etc/grids.php` / `etc/forms.php` | `Backend/UI/Grid/GridExtension.php`, `Backend/UI/Form/FormExtension.php` |
| Setting | `etc/settings.php` + default in `etc/config.php` | `Seo/etc/` |
| E-mail | `etc/emails.php` + Blade in `view/base/templates/email/` | `User/etc/emails.php`, `AdminPasswordRecovery` |
| Scheduled task | `etc/schedule.php` | `src/Framework/Schedule/ModuleSchedule.php` |
| Console command | `etc/commands.php` | `User/etc/commands.php` |
| Cached storefront page | `Page::make(...)->cacheable()` + tags | README, "Full page cache" |
| Segment / visitor data | `etc/segments.php` / `etc/private.php` | `tests/Fixtures/segment`, `slpxxv/cosmos-customer` |
| Friendly URL | `UrlRewriter` + `etc/url_handlers.php` | `tests/Fixtures/url` |
| Sitemap pages | `etc/sitemap.php` | `Seo/Infrastructure/Sitemap` |
| React component | `view/frontend/react/<Name>.tsx` + `"component"` in layout, plus Blade template | `Theme/view/frontend/react/Footer.tsx` |

Paths are under `modules/Cosmos/` unless they start with `src/` or `tests/`.

## Done means

1. A test in `modules/Cosmos/<Name>/Tests` covering the behaviour, including the denied case for admin routes.
2. New migration file, never an edited one.
3. `composer check` passes.
4. `CHANGELOG.md`, and `README.md` for a new extension point.
