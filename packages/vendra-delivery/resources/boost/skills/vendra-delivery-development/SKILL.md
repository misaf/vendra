---
name: vendra-delivery-development
description: "Create, modify, review, or test the Vendra Delivery module in packages/vendra-delivery. Use for DeliveryZone, DeliverySlot, Delivery, delivery bands and radii, delivery fees, dropped pins and distances, DeliveryZoneMatcher, DeliveryQuote, DeliverySchedule, bookable dates and same-day cutoffs, ScheduleDeliveryAction, delivery migrations and factories, delivery policies and permission seeders, the vendra-delivery:seed command, DeliveryPlugin, SalesCluster delivery resources, translations, or configuration."
---

# Vendra Delivery

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-delivery` and `composer stan`.

Use this skill with `laravel-best-practices` for Laravel PHP, `pest-testing` when tests change, and `vendra-permission-development` when policies or permissions change. Use `tailwindcss-development` only for Blade or Tailwind UI.

## Module Boundary

Treat `packages/vendra-delivery` as the source of delivery zoning, scheduling, and fee behavior plus its Filament administration UI.

- Use namespace `Misaf\VendraDelivery`.
- Keep models, factories, migrations, policies, permission enums, seed commands, Filament classes, config, translations, and tests inside this module.
- Keep orders, order lines, and order lifecycle in `misaf/vendra-order`; keep addresses in `misaf/vendra-address`; keep catalog and payment concerns out entirely.
- Keep API schemas and routes in `misaf/vendra-delivery-api`.
- Keep dependencies explicit and request approval before introducing new packages.

## Domain Standards

- Anchor each zone to its own `origin_latitude`/`origin_longitude` so a tenant with two studios can price from either.
- Measure distance with `GeoDistance::kilometres()`; bands are kilometres wide, so a spherical haversine is precise enough and needs no projection.
- Order bands by `position`, tightest radius first, and stop at the first band that covers the point.
- Model the "beyond our usual range" band as an active zone with a null `max_distance_km` and `requires_quote` set.
- Return a `DeliveryQuote` from matching; it carries the zone, distance, fee in minor units, currency, and whether the address must be quoted by hand.
- Store money as unsigned integers in minor units cast with `MoneyIntegerCast` against the row's own `currency_code`.
- Keep one delivery per order: `ScheduleDeliveryAction` locks and updates the existing row rather than inserting a second.
- Treat bookable dates as a business rule in `DeliverySchedule`, not a client concern: an order placed after the same-day cutoff starts from tomorrow.
- Use typed Eloquent relationships with PHPDoc generics, Laravel model attributes, explicit casts, final classes, and `declare(strict_types=1)`.

## Tenant Awareness

- Derive tenancy only from `misaf/vendra-support`; never reference `Misaf\VendraTenant`.
- Apply `BelongsToTenant` to `DeliveryZone`, `DeliverySlot`, and `Delivery`, and use `TenantSchema` in the migration.
- Never assign `tenant_id` manually or add a `tenant_aware` configuration value.
- Keep factories and permission seeders functional with tenancy enabled or disabled.

## Filament And Permissions

- Register the resources through `DeliveryPlugin` and `DeliveryServiceProvider`, respecting configured panel IDs.
- Keep zones and windows fully editable and reorderable; keep deliveries view-only apart from deletion.
- Use `vendra-delivery::attributes` and `vendra-delivery::navigation` translation keys for every visible label.
- Keep policy methods aligned with exposed actions and backed by the module's permission enums.
- Update `PermissionPolicySeeder` and `vendra-delivery:seed` whenever permission cases change.

## Data And Localization

- Keep the package migration reversible and ensure deleting an order cascades to its delivery while zones and windows are restricted from deletion while referenced.
- Keep one delivery per order enforced by a unique index inside the tenant boundary.
- Update English, German, and Persian locale files together, with sorted keys and parity.

## Testing And Verification

- Add focused Pest tests for band selection, out-of-range quotes, the same-day cutoff, rescheduling, capacity, migration constraints, policy permissions, and plugin/resource registration.
- Add Livewire tests when Filament interaction behavior changes materially.
- Run `php artisan test --compact packages/vendra-delivery/tests`.
- Run PHPStan against the module source, factories, and seeders.
- Run `vendor/bin/pint --dirty --format agent` after changing PHP files.
