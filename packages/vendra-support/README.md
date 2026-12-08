# Vendra Support

Shared contracts, tenancy tools, and Filament components for Vendra packages.

## Features

- Tenant resolution, model scoping, ownership, schema helpers, and seeders.
- Optional tag, attribute, currency, and stock restoration contracts.
- Subscription charging, plan entitlements, and tenant usage reporting.
- Settings registration, Filament fields and columns, and shared navigation.
- Query helpers, policy authorization, and request and job context.

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-support
```

To customize the shared panel configuration, publish it.

```bash
php artisan vendor:publish --tag=vendra-support-config
```

## Usage

Use [`BelongsToTenant`](src/Tenancy/BelongsToTenant.php) on a tenant-owned
Eloquent model and [`TenantSchema`](src/Tenancy/TenantSchema.php) in its
migrations. For custom queries, [`TenantAwareness`](src/Tenancy/TenantAwareness.php)
can constrain results to a tenant or to tenantless rows.

Integrate through the [shared contracts](src/Contracts). The default bindings
let consumers start before optional providers are installed. Concrete providers
supply implementations. Missing integration tables use the fallback. Laravel
reports unexpected failures when a fallback is returned.

[`StockRestorer`](src/Contracts/StockRestorer.php) receives quantities keyed by
sellable ID. Its default binding throws when asked to restore stock. Run
restoration in the same transaction as the state change that requires it.

Use [`TenantSeeders`](src/Tenancy/TenantSeeders.php) to register a package seed
command with a priority. Store provisioning runs the registered
`seeders()` methods inside the new tenant, including during web requests.
Register a seed command through the package service provider.

Use [`RegistersSettings`](src/Settings/RegistersSettings.php) to register
package settings and migrations. For Filament boolean fields, use
`BooleanToggle` for forms, `BooleanToggleColumn` for inline editing, and
`BooleanIconEntry` or `BooleanIconColumn` for display. Keep validation and
authorization in the consuming resource.

Use [`BackedEnumColumns`](src/Database/BackedEnumColumns.php) when a forward
migration constrains a status column. The helper validates existing values
before changing the schema.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-support`.

## License

MIT. See [LICENSE](LICENSE).
