# Vendra Document

Private jurisdiction-aware user profile documents for Vendra applications.

## Features

- Dynamic `documents` relation on Vendra user profiles
- Filament relation manager contributed through the User Profile extension registry
- Private single-file document storage through Vendra Multimedia — files are never publicly visible by default
- Open document type with ISO issuing country and structured JSON metadata for jurisdiction-specific fields
- Tenant-aware storage and permission-seeded authorization

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-document
php artisan vendor:publish --tag=vendra-document-migrations
php artisan migrate
```

Tenant columns are added automatically when a tenant provider is active. If
tenancy is enabled after this migration has run, use
`php artisan vendra-tenant:enable {tenant}` to retrofit the table and assign
existing unscoped records.

The service provider and the user-profile relation manager are auto-registered.

## Usage

Document permissions seed automatically when a tenant is provisioned. To seed them manually:

```bash
php artisan vendra-document:seed {tenant}
```

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-document`.

## License

MIT. See [LICENSE](LICENSE).
