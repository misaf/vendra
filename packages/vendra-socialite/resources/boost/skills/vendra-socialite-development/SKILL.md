---
name: vendra-socialite-development
description: "Create, modify, review, or test the Vendra Socialite module in packages/vendra-socialite. Use for OAuth social login, filament-socialite wiring, the `SocialiteUser` model, `SocialiteRegistrar`, the socialite_users migration, provider (Google/GitHub) configuration, and the socialite service provider / plugin registration."
---

# Vendra Socialite

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-socialite` and `composer stan`.

Use `socialite-development` for OAuth flows, `laravel-best-practices` for Laravel PHP and `pest-testing` when tests change. Before editing, inspect the installed package versions and search Laravel Boost documentation for Socialite and Filament integration behavior.

## Module Boundary

`packages/vendra-socialite` is the optional social-login add-on for Vendra. It depends on `misaf/vendra-user` but `misaf/vendra-user` must never depend on it — requiring this package alone enables social login.

- Use namespace `Misaf\VendraSocialite`.
- Keep the `SocialiteUser` model, `create_socialite_users_table` migration, `Support\SocialiteRegistrar`, config, and `SocialiteServiceProvider` inside this module.
- Do not reintroduce socialite code, config, dependencies, or the `socialite_users` schema into `misaf/vendra-user`.

## Domain Standards

- `SocialiteUser` extends `dutchcodingcompany/filament-socialite`'s base model and adds `BelongsToTenant`, overriding `findForProvider`/`createForProvider` (the base uses `self`, which bypasses the tenant scope).
- Derive tenancy from `misaf/vendra-support` (`BelongsToTenant`, `TenantSchema`), never `Misaf\VendraTenant`.
- Register the `filament-socialite` plugin on the panels in `config/vendra-socialite.php` through `SocialiteServiceProvider`; build the plugin in `SocialiteRegistrar::make()`.
- Map OAuth accounts onto the `misaf/vendra-user` `username`-based schema in `SocialiteRegistrar::createUserUsing` (unique username, verified email, a random password from `vendra-user`'s `PasswordGenerator::generate()`), creating the user through `vendra-user`'s `CreateUserAction` with the current tenant from `TenantResolver`.
- Provider OAuth credentials belong in the host `config/services.php` (`google`, `github`), not in this module.

## Testing

- Cover the `SocialiteUser` contract/tenant-ownership, `SocialiteRegistrar` username derivation and user creation, and keep the arch presets plus `not->toUse('Misaf\VendraTenant')` in `tests/ArchTest.php`.
- Run module checks from the repo root: `php artisan test --compact --testsuite=vendra-socialite`.
- If PHP files changed, run `vendor/bin/pint --dirty --format agent`.
