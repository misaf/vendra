---
name: vendra-custom-page-api-development
description: "Create, modify, review, or test the Vendra Custom Page API Platform package in packages/vendra-custom-page-api, including the CustomPageResource and CustomPageCategoryResource `ApiResource` DTOs, CustomPageLinksHandler and CustomPageMapper state classes, query parameters, relationships, operations, and provider wiring."
---

# Vendra Custom Page API

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-custom-page-api` and `composer stan`.

Use this skill together with `laravel-best-practices` and `pest-testing`.

## Module Boundary

- Keep API code in `packages/vendra-custom-page-api` under `Misaf\VendraCustomPageApi`.
- Depend on `Misaf\VendraCustomPage` models; do not duplicate models, migrations, factories, policies, or Filament UI.
- Inherit tenant scoping from domain models and never reference `Misaf\VendraTenant` in production code.
- Do not require `misaf/vendra-localization` or attach `vendra.locale`; the host application owns optional locale resolution.

## API Platform Contract

- Expose read models as API Platform resources in `src/ApiResource` (`CustomPageResource`, `CustomPageCategoryResource`), served by the shared `EloquentResourceProvider` with `CustomPageLinksHandler`, `CustomPageCategoryLinksHandler`, and their mappers in `src/State`.
- Keep the `/content/custom-pages` and `/content/custom-page-categories` resources read-only.
- Expose translated JSON columns as `array<string, string>` locale maps and hydrate them from the domain models' translations in the state provider.
- Declare supported query parameters as `QueryParameter`s on the resource operations, using API Platform filters (`EqualsFilter`, `BooleanFilter`, ...) with Laravel `constraints`.
- Apply every declared parameter inside the state provider when building the Eloquent query.

## Verification

- Test each resource operation, its query parameters, and architecture.
- Run package Pest tests, PHPStan, Composer validation, and Pint.
