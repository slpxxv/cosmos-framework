# Cosmos

Modular Laravel application (`slpxxv/cosmos`, type `project`). Kernel in `src/Framework`, features in `modules/`, optional features installed with Composer as `cosmos-module` packages.

## Stack

| Area | Used |
|---|---|
| Language | PHP 8.4, `declare(strict_types=1)` |
| Framework | Laravel 13 (13.48), Blade |
| Storefront | Blade, or Inertia 3 + React 19 + TypeScript with SSR (Vite 8). Admin is Blade only |
| Tests | PHPUnit 12, SQLite in memory; module tests run on Orchestra Testbench 11 |
| Style | Laravel Pint |
| Layouts | JSON (`src/Framework/View/Layout/layout.schema.json`) |

## Commands

```bash
composer check                              # lint + all tests: run before reporting a change as done
composer test                               # tests/ and modules/*/*/Tests
vendor/bin/phpunit --filter PageCacheTest   # one class or method
vendor/bin/pint                             # fix style
php artisan cosmos:upgrade                  # after changes to etc/, layouts or migrations
npm run build                               # after .tsx changes; then restart php artisan inertia:start-ssr
```

## Finding your way

A code graph lives in `graphify-out/` (not committed). For "how does X connect to Y" or "what uses X":

```bash
graphify query "how is the full page cache invalidated"
graphify explain "CacheManager"
graphify path "UrlRewriter" "CachePage"
graphify update .        # after code changes; local, no tokens. Creates the graph when missing
```

The graph covers PHP and TypeScript symbols, not the arrays in `etc/*.php`, layout JSON or Blade templates: search those with `grep`.

| Path | Content |
|---|---|
| `src/Framework/` | kernel: Module, View (layouts, themes), Frontend (Inertia), PageCache, Segment, Cache, Schedule, Console, Testing |
| `modules/Cosmos/` | Theme, Backend, Config, User, Email, Media, UrlRewrite, Seo |
| `resources/js/cosmos`, `resources/vite` | React runtime and Vite plugin; `resources/js/{app,ssr}.tsx` are the entry points |
| `app/`, `routes/`, `config/` | the Laravel application itself |
| `themes/` | `frontend/Cosmos/{blank,orbit}` (orbit is the default), `admin/Cosmos/backend` |
| `config/cosmos.php` | every option of the core |

Packages live in their own repositories: `slpxxv/cosmos-customer` (customers), `slpxxv/cosmos-cms` (pages and blocks; also a reference for an admin module package). A change to a public contract (grids, forms, segments, e-mails, page cache) must be checked against it.

## Skills

- `extend-cosmos`: add a module, admin screen, setting, e-mail, scheduled task, cached page…
- `release`: publish a version.

## Where things go

- Feature needed by every application: core module. Optional or business-specific: a `cosmos-module` package (`cosmos:make:module Vendor_Name --package`). Pages and content of one project: `app/`, `modules/<Vendor>/`, `themes/<area>/<Vendor>/`.
- Layers: `Domain` (plain PHP, no Laravel) → `Application` (use cases, all writes) → `Infrastructure` (Eloquent, migrations) → `UI` (controllers, blocks, grids). Entities have `snapshot()` / `fromSnapshot()`.
- Modules extend each other through `etc/*.php`, layouts and events, not by editing each other. `module.json` `sequence` must list every module used.
- A block with a React component needs both the Blade template and the `.tsx`: applications run either renderer.

## Compatibility

Projects are clones of this repository and pull updates from it: keep public classes, block names, layout handles and settings paths backward compatible, and add new migrations instead of editing released ones.

- Cached pages (`Page::cacheable()`) hold no personal data and no CSRF token.
- Links in e-mails, sitemap and canonical come from `APP_URL`, never from the request host.

## Tests

- Module and framework tests extend `Tests\TestCase` (Testbench); `tests/Feature/InstallationTest.php` boots the real application. `phpunit.xml` pins env values so that a local `.env` cannot change results.
- `tests/TestCase.php` adds `tests/Fixtures/app` as project modules: its `Acme_Home` provides `/`.
- Modules are discovered before `defineEnvironment`. For another fixture module, swap the `ModuleRegistry` instance in the test (see `tests/Feature/GridExtensionTest.php`).
- After changing settings inside one test, call `$this->app->forgetScopedInstances()`.

## Conventions

- Code and UI strings (`__()`) in English; README and CHANGELOG in Polish.
- No comments in code. Docblocks only for types that PHP cannot express.
- User-visible changes go to `CHANGELOG.md`; new extension points also to `README.md`.
- Commit and push only when asked. Never force push `main`.
