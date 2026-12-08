---
name: vendra-testing-development
description: "Create, modify, review, or test the Vendra Testing utilities module in packages/vendra-testing. Use for shared Pest expectations, TranslationParity helpers, sortable Filament table assertions, provider-neutral tenant and user factories, deterministic Pennant feature state, Filament admin test context, and other reusable test scaffolding consumed by Vendra module suites."
---

# Vendra Testing

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-testing` and `composer stan`.

## Module Boundary

Treat `packages/vendra-testing` as shared, module-agnostic test utilities.

- Use namespace `Misaf\VendraTesting`.
- Own reusable Pest expectations and helpers (`Expectations`, `TranslationParity`, `TableSorting`) here.
- Own the provider-agnostic helpers in `src/Helpers.php` (files-autoloaded): `testTenantModel()`, `createTestTenant()`, `makeCurrentTestTenant()`, `switchToTestTenant()`, `currentTestTenant()`, `forgetCurrentTestTenant()` (via the `misaf/vendra-support` `TenantResolver` / `TenantAwareness` contracts) and `testUserModel()` / `createTestUser()` (via `auth.providers.users.model`). They no-op (returning null) when tenancy is disabled.
- Use `makeCurrentTestTenantWithFeatures()` for deterministic Pennant state and `setUpFilamentAdminTestContext()` for the shared admin panel, authenticated admin, tenant, resource, and feature setup. Keep both provider-neutral and fail clearly when required providers are absent.
- Module test suites must use these helpers instead of importing `Misaf\VendraTenant`; only `vendra-tenant` tests may import the concrete provider (enforced by the root `PackageManifestConsistencyTest`).
- Keep utilities generic: no dependency on a specific domain module and no concrete tenant provider reference (`Misaf\VendraTenant`). `misaf/vendra-support` is the one sanctioned dependency.
- Keep cross-module dependencies explicit in `composer.json`.

## Utility Standards

- Keep custom expectations composable and well-named so consuming suites read clearly.
- Keep `toSortByEverySortableColumn()` delegated to `TableSorting`; verify all sortable columns ascending and optionally descending without embedding module-specific columns or records.
- Keep translation-parity and key-sorting helpers deterministic and locale-order independent.
- Treat helper signatures as a public contract; deprecate rather than break when evolving them.

## Testing And Verification

- Cover the utilities themselves with focused tests where behavior is non-trivial (e.g. key-sorting comparison logic).
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus `arch()->expect('Misaf\VendraTesting')->not->toUse('Misaf\VendraTenant')`.
- Run checks from the host app: `php artisan test --compact --testsuite=vendra-testing` and `composer stan`.
- If PHP files changed, run `vendor/bin/pint --dirty --format agent`.
