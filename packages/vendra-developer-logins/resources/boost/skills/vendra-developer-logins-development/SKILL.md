---
name: vendra-developer-logins-development
description: "Create, modify, review, or test the Vendra Developer Logins package in packages/vendra-developer-logins. Use for local-only Filament login shortcuts, DeveloperLoginsRegistrar, role and guard filtering, configured credential or label columns, panel registration, enablement safeguards, package configuration, and registrar tests."
---

# Vendra Developer Logins

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-developer-logins` and `composer stan`.

## Security Boundary

- Work inside `packages/vendra-developer-logins` with namespace `Misaf\VendraDeveloperLogins`.
- Preserve all enablement gates: local environment, enabled configuration, and at least one eligible user.
- Resolve users through the configured role and current authentication guard; do not expose arbitrary accounts.
- Respect configured credential and label columns, discard invalid values, and never log credentials.
- Register through `DeveloperLoginsServiceProvider` only on configured panels.
- Keep the package tenant-provider agnostic and never import `Misaf\VendraTenant`.

## Change Checklist

- Add focused Pest tests for local/non-local behavior, disabled configuration, missing roles/users, role and guard filtering, configured columns, switching, and panel registration.
- Preserve the architecture expectation that `Misaf\VendraDeveloperLogins` does not use `Misaf\VendraTenant`.
- Run `php artisan test --compact --testsuite=vendra-developer-logins` and `composer stan`; run Pint when PHP changes.
