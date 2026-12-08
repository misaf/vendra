---
name: vendra-verification-development
description: "Create, modify, review, or test the optional Vendra Verification provider in packages/vendra-verification, including provider-neutral user-profile verification records."
---

# Vendra Verification

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-verification` and `composer stan`.

- Keep this package independently installable and one-way dependent on `vendra-user-profile`.
- Register `verifications` dynamically through the User Profile extension registry.
- Keep `VerificationPolicy`, `VerificationPolicyEnum`, and `PermissionPolicySeeder` aligned for Filament strict authorization.
- Keep verification types, statuses, and providers open; store jurisdiction/provider-specific details in JSON metadata.
- Do not depend on Vendra Address, Phone, or Document. The host app may orchestrate providers.
- Keep scalar fields non-translatable unless explicitly listed in `$translatable`.
