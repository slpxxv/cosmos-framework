# cosmos-framework

Core of [Cosmos](https://github.com/slpxxv/cosmos): module system, themes, JSON layouts, admin area, settings, users and ACL on Laravel 13 (PHP 8.4).

To build an application, start from the skeleton:

```bash
composer create-project slpxxv/cosmos myapp
```

## Development

```bash
composer install
npm install
npx playwright install chromium

composer check   # Pint, Rector, Larastan, PHPUnit
npm run check    # Biome, TypeScript, Playwright with axe
```

`composer refactor`, `vendor/bin/pint --blade` and `npm run lint:fix` apply the automatic fixes.
