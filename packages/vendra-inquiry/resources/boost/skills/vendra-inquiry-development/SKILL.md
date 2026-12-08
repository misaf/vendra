---
name: vendra-inquiry-development
description: "Create, modify, review, or test the Vendra Inquiry module in packages/vendra-inquiry. Use for Inquiry, contact enquiries, the storefront contact form, SubmitInquiryAction, InquiryState (Spatie model states: Open, Answered, Closed), answering, closing and reopening enquiries, inquiry migrations and factories, inquiry policies and permission seeders, the vendra-inquiry:seed command, InquiryPlugin, CustomersCluster, InquiryResource, translations, or configuration."
---

# Vendra Inquiry

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-inquiry` and `composer stan`.

Use this skill with `laravel-best-practices` for Laravel PHP, `pest-testing` when tests change, and `vendra-permission-development` when policies or permissions change. Use `tailwindcss-development` only for Blade or Tailwind UI.

## Module Boundary

Treat `packages/vendra-inquiry` as the source of storefront contact-enquiry behavior and its Filament inbox.

- Use namespace `Misaf\VendraInquiry`.
- Keep models, factories, migrations, policies, permission enums, seed commands, Filament classes, config, translations, and tests inside this module.
- Keep orders, carts, deliveries, catalog, and customer accounts outside this module. An enquiry is a message, not a transaction.
- Keep API schemas and routes in `misaf/vendra-inquiry-api`.
- Keep dependencies explicit and request approval before introducing new packages.

## Domain Standards

- Model an enquiry with a name, email, optional phone, optional occasion slug, verbatim message, an `InquiryState` status (Spatie model states), optional source and locale, optional metadata, and an `answered_at` stamp.
- A new enquiry starts in `States\Open` (stored as `new`); badge the inbox on the `unanswered()` scope. The state class is `Open` because `New` is a reserved word.
- Validate at the caller (e.g. `misaf/vendra-inquiry-api`'s `SubmitInquiryRequest`) before calling `SubmitInquiryAction`; the action does not validate.
- Change status only through `markAnswered()`, `close()`, and `reopen()`, which run `InquiryState` transitions. `AnswerInquiryTransition` stamps `answered_at` and `ReopenInquiryTransition` clears it; never write the status column directly.
- Use typed Eloquent relationships with PHPDoc generics, Laravel model attributes, explicit casts, final classes, and `declare(strict_types=1)`.

## Tenant Awareness

- Derive tenancy only from `misaf/vendra-support`; never reference `Misaf\VendraTenant`.
- Apply `BelongsToTenant` to `Inquiry` and use `TenantSchema` in its migration.
- Never assign `tenant_id` manually or add a `tenant_aware` configuration value.
- Keep factories and permission seeders functional with tenancy enabled or disabled.

## Filament And Permissions

- Register `InquiryResource` through `InquiryPlugin` and `InquiryServiceProvider`, respecting configured panel IDs.
- Keep the inbox read-and-triage only: enquiries arrive from the storefront, so `create` is denied.
- Any move between two different statuses is allowed; moving to the current status throws `TransitionNotFound`. Filament actions show themselves with `$record->status->canTransitionTo(...)`, so the UI and the state config never disagree.
- Use `vendra-inquiry::attributes`, `vendra-inquiry::navigation`, `vendra-inquiry::enums`, and `vendra-inquiry::messages` translation keys for every visible label.
- Keep policy methods aligned with exposed actions and backed by `InquiryPolicyEnum` permissions.
- Update `PermissionPolicySeeder` and `vendra-inquiry:seed` whenever permission cases change.

## Data And Localization

- Keep the package migration reversible and index status, email, occasion, and arrival time within the tenant boundary.
- Store the sender's locale so a reply can be written in the language they wrote in.
- Update English, German, and Persian locale files together, with sorted keys and parity.

## Testing And Verification

- Add focused Pest tests for submission validation, defaults, status transitions, migration constraints, policy permissions, plugin/resource registration, and tenant independence.
- Add Livewire tests when Filament interaction behavior changes materially.
- Run `php artisan test --compact packages/vendra-inquiry/tests`.
- Run PHPStan against the module source, factories, and seeders.
- Run `vendor/bin/pint --dirty --format agent` after changing PHP files.
