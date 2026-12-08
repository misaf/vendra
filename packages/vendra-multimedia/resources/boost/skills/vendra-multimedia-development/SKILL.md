---
name: vendra-multimedia-development
description: "Create, modify, review, or test the Vendra Multimedia package in packages/vendra-multimedia. Use for Multimedia records, Spatie Media Library integration, reusable media concerns and conversions, polymorphic media ownership, migrations, policies, Filament resources, configuration, translations, package wiring, and the vendra-multimedia-api boundary."
---

# Vendra Multimedia

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-multimedia` and `composer stan`.

## Module Boundary

Treat `packages/vendra-multimedia` as the source of multimedia domain behavior and Filament admin UI.

- Use namespace `Misaf\VendraMultimedia`.
- Keep domain models, factories, seeders, policies, observers, console commands, Filament classes, config, migrations, translations, and tests inside this module.
- Do not place multimedia domain code in the host app unless the host app is only integrating the module.
- Keep API serialization and API Platform route behavior out of this module; use `vendra-multimedia-api` for that.

## Domain Model Standards

Follow the existing `Multimedia` patterns for new multimedia entities.

- Use `declare(strict_types=1)`, final classes, typed method signatures, and PHPDoc generics for relationships.
- Prefer only the Laravel attributes already used by the affected sibling model; do not add model attributes merely because another package uses them.
- Keep the module tenant-agnostic: derive tenant awareness purely from the bound `TenantResolver` in `misaf/vendra-support` (`TenantAwareness`, `BelongsToTenant`, `TenantSchema`, `RequiresCurrentTenant`). The module must build and run whether or not a tenant provider is installed, so never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. There is no `tenant_aware` config toggle.
- Hide `tenant_id` and keep tenant behavior centralized in the support layer; do not duplicate tenant scoping or `tenant_id` assignment in models, Filament resources, factories, or seeders. `BelongsToTenant` assigns `tenant_id` on `creating` from the current tenant.
- Reuse only the traits and conventions present on the affected sibling model; do not infer translations, media, slugs, sorting, or soft deletes from another package.

## Filament Standards

Keep every resource that declares a `$cluster`, including its pages, tables, and resource-scoped widgets, under `src/Filament/Clusters/Resources/` with the matching `Misaf\VendraMultimedia\Filament\Clusters\Resources` namespace and plugin discovery path. Resources without a cluster belong under `src/Filament/Resources/`. Keep dashboard widgets in `src/Filament/Widgets`.

- Register module UI through the module `Plugin` and `ServiceProvider`; do not manually wire resources in unrelated panel providers.
- Keep `MultimediaResource` thin by delegating table configuration to `Tables/MultimediaTable.php`. Do not add a form schema unless media records intentionally become editable here.
- `Filament\Forms\Components\ModelImageUpload` (live image upload with grid panel and responsive images, full width), `Filament\Infolists\Components\ModelImageEntry` (full width), and `Filament\Tables\Columns\ModelImageColumn` (centered, stacked `thumb-table` conversion, lazy-loaded) are the shared image components for consumer packages. Keep them collection-agnostic: the media collection and default image URL are chained at the call site.
- Use this module's translation keys (`vendra-multimedia::attributes`, `vendra-multimedia::navigation`) for labels, breadcrumbs, and navigation.
- Prevent N+1 issues in tables and relation managers with eager loading, `withCount`, or computed state based on loaded relationships.
- Use public media visibility only when public access is actually required.

## Permissions And Navigation

Use policy enums and policies as the permission source.

- Add enum cases for every resource action the panel exposes.
- Keep policy method names aligned with Filament actions: `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `restore`, `restoreAny`, `forceDelete`, `forceDeleteAny`, `replicate`, and `reorder` as applicable.
- Update `PermissionPolicySeeder` when new permissions are introduced.
- Keep navigation labels and groups configurable through the module `Plugin` and `config/vendra-multimedia.php`. Do not add a `tenant_aware` config value; tenant awareness derives from the bound `TenantResolver`.

## Data And Localization

Migrations, factories, seeders, and translation files are part of the contract.

- Use package migrations in `database/migrations`, with stubs only when the install flow expects publishing.
- Keep Media Library's complete Vendra schema in one final create migration, including optional tenant ownership; do not publish Spatie's media migration separately.
- Use factories under `database/factories` and seeders under `database/seeders`. Keep them tenant-safe: import no concrete tenant provider and set no `tenant_id` directly; let `BelongsToTenant` assign it from the current tenant so they work with tenancy on or off.
- Keep demo fixtures deterministic and tenant-safe.
- Update all supported locales together and keep translation keys sorted.
- Preserve translation key parity tests when adding labels or attributes.

## Testing And Verification

Prefer focused Pest tests in the module.

- Add or update unit tests for model contracts, policy permission coverage, resolver-derived tenant awareness, navigation/config behavior, and translation parity.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus an expectation that the module stays tenant-agnostic, e.g. `arch()->expect('Misaf\VendraMultimedia')->not->toUse('Misaf\VendraTenant')`.
- Add feature or Livewire tests when changing Filament behavior with meaningful user-visible effects.
- Run checks from the host app: `php artisan test --compact --testsuite=vendra-multimedia` and `composer stan`.
