---
name: vendra-address-development
description: "Create, modify, review, or test the optional Vendra Address provider in packages/vendra-address, including international user-profile addresses, migrations, models, factories, and Filament relation management."
---

# Vendra Address

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-address` and `composer stan`.

- Keep this package independently installable and coupled only one-way to `vendra-user-profile`.
- Register `addresses` dynamically and contribute UI through `UserProfileRelationManagers`; User Profile must never import this package.
- Keep `AddressPolicy`, `AddressPolicyEnum`, and `PermissionPolicySeeder` aligned for Filament strict authorization.
- Model international addresses with ISO country code and generic locality/administrative fields. Put country-specific structured fields in JSON metadata.
- Do not mark address fields translatable unless explicitly added to `$translatable`; otherwise use scalar columns and normal Filament inputs.
- Store no concrete tenant provider references; tenant ownership comes from Vendra Support.
- Keep exactly one default address (`is_default`) per user profile through the synchronous `Observers\AddressObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `default_profile_guard` unique index backs it in the database.
