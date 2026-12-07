# Vendra Permission

Role and permission management for Vendra applications.

## Features

- Role and permission resources in the shared `Customers` cluster
- Role and permission CRUD resources
- Manage role-permission relations from role pages
- Tenant-scoped Pennant feature flags for module/resource access
- Feature toggle Artisan command per tenant
- Policy classes and enums for role/permission actions
- Translation files for `en`, `de`, and `fa`
- Configurable `Gate::after()` admin bypass role

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-permission
```

Publish Spatie Permission's configuration if it is not already present, then
publish Vendra's tenant-aware permission migration:

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --tag=permission-config
php artisan vendor:publish --tag=vendra-permission-migrations
php artisan migrate
```

Optional: publish module translations:

```bash
php artisan vendor:publish --tag=vendra-permission-translations
```

Optional: publish module config:

```bash
php artisan vendor:publish --tag=vendra-permission-config
```

If you use Pennant with the database driver, ensure Pennant storage is migrated in your application.

## Usage

Use the Roles and Permissions resources in the Filament Customers cluster.
For tenant-aware installs, configure Spatie Permission to use the package
models and team foreign key before migrating. See the guide for the full setup
and the interaction between permissions and Pennant feature flags.

## Further reading

[Configuring Spatie, Filament permissions, and Pennant](docs/access-control.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-permission`.

## License

MIT. See [LICENSE](LICENSE).
