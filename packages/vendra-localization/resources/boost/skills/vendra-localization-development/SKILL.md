---
name: vendra-localization-development
description: "Create, modify, review, or test the Vendra Localization module in packages/vendra-localization. Use for the LocaleResolver contract, the resolver chain (Accept-Language, query, route, user), the vendra.locale middleware, Vary-header handling, and localization service-provider wiring."
---

# Vendra Localization

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-localization` and `composer stan`.

## Module Boundary

Treat `packages/vendra-localization` as framework-level request locale resolution.

- Use namespace `Misaf\VendraLocalization`.
- Own the `LocaleResolver` contract, resolver implementations, the resolver chain, the `vendra.locale` middleware, and `Vary`-header support here.
- Keep the module free of domain models and tenant-provider references (`Misaf\VendraTenant`); it must build and run standalone and tenant-agnostic.

## Resolution Standards

- Keep the `ChainLocaleResolver` precedence explicit (e.g. route, then query, then user, then Accept-Language) and documented; each resolver returns a supported locale or nothing.
- Apply the resolved locale via the `vendra.locale` middleware; keep `ProvidesVaryHeaders` accurate so caches vary correctly on negotiated locales.
- Validate resolved locales against the application's supported set before applying them.

## Testing And Verification

- Keep tests purposeful: cover each resolver, the chain precedence, middleware application, and `Vary`-header output.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus `arch()->expect('Misaf\VendraLocalization')->not->toUse('Misaf\VendraTenant')`.
- Run checks from the host app: `php artisan test --compact --testsuite=vendra-localization` and `composer stan`.
- If PHP files changed, run `vendor/bin/pint --dirty --format agent`.
