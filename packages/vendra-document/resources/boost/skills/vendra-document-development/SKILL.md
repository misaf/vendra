---
name: vendra-document-development
description: "Create, modify, review, or test the optional Vendra Document provider in packages/vendra-document, including private jurisdiction-aware user-profile documents."
---

# Vendra Document

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-document` and `composer stan`.

- Keep this package independently installable and dependent only on `vendra-user-profile`, `vendra-multimedia`, and shared support infrastructure.
- Register `documents` dynamically through the User Profile extension registry.
- Keep `DocumentPolicy`, `DocumentPolicyEnum`, and `PermissionPolicySeeder` aligned for Filament strict authorization.
- Keep document type open, store ISO issuing country, and use JSON metadata for jurisdiction-specific structured fields.
- Use Vendra Multimedia's Spatie Media Library integration with a private single-file collection. Do not restore custom `disk` or `path` columns or a raw Filament `FileUpload`.
- Use private file visibility and never expose identity documents through public storage by default.
- Do not make scalar document fields translatable unless the model explicitly declares them.
