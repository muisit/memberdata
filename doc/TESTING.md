# Testing

This document describes how to run the test suites of this project. The test
suites are maintained for the Team Tester (MEMTest); keep them green.

## Front-end (Vue/TypeScript)

The front-end uses [Vitest](https://vitest.dev). Test files live in `vue/tests/`
and use the `*.spec.ts` naming convention. They are run inside a `node:24`
Docker container so no local Node version is required:

```bash
cd vue
docker run --rm -v "$PWD:/app" -w /app node:24 \
    sh -c "npm ci --no-audit --no-fund --frozen-lockfile && npm run test:unit -- --run"
```

Notes:

- `npm ci` uses `--frozen-lockfile`: update dependencies via `npm` in the
  container and commit the updated `package-lock.json` explicitly.
- Tests use the jsdom environment (see `vitest.config.ts`). No component-mount
  tests yet; the current tests cover `vue/src/lib/` helpers only.

## Back-end (PHP)

The back-end uses PHPUnit 10 (dev dependency in `composer.json`). Test files
live in `tests/Unit/` and use the `*Test.php` naming convention. Run them with
the official PHP Docker image:

```bash
# (re)install dependencies when composer.json changed
docker run --rm -v "$PWD:/app" -w /app composer:2 composer install

docker run --rm -v "$PWD:/app" -w /app php:8.3-cli php vendor/bin/phpunit
```

Notes:

- The configuration is in `phpunit.xml.dist` (bootstrap: `tests/bootstrap.php`).
- The bootstrap provides minimal WordPress stubs (`__()`); classes under test
  must be pure PHP without WordPress runtime dependencies. WordPress-coupled
  classes (models using `$wpdb`, controllers, `lib/Display.php`) are
  **out of scope** until a WordPress test harness is added.
- The project autoloader uses a classmap (`composer.json` → `autoload.classmap`
  for `models` and `lib`); run `composer dump-autoload` after adding class files.

## Conventions

- Only test application code, features and business rules. Do not write tests
  for deployment scripts, migrations, factories or other infrastructure.
- Stay away from mocks, reflection, prototype adjustments and private-method
  testing wherever possible.
- Keep the suites small and happy-flow oriented: this is a basic suite, not a
  coverage exercise.
- Add brief comments in test files explaining what is tested and suggestions
  for further extension, directed at the Team Tester.
