# Vendra Store

The Store domain supplies Vendra’s concrete tenant, its domains, and its
storefront lifecycle. A store is the tenant boundary for its products, orders,
customers, and vendors.

## Features

- Concrete tenant model with domain routing and provisioning status.
- Store administrator setup and optional reseller billing.
- Managed storefront deployments and recovery through a runtime adapter.

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

The shipped provisioner uses Laravel Docker Engine. Reseller billing is optional.

## Installation

```bash
composer require misaf/vendra-store
php artisan vendor:publish --tag=vendra-store-config
php artisan vendor:publish --tag=vendra-tenant-config
```

Configure [Store as the tenant model](docs/store-lifecycle.md#store-as-tenant),
then publish and run the migrations. Install the schema for required domain
packages in the host before migrating Store.

```bash
php artisan vendor:publish --tag=vendra-store-migrations
php artisan migrate
```

## Usage

Provision the tenant and its initial administrator through the domain action.
The host needs a queue worker to finish provisioning.

```php
use Misaf\VendraStore\Actions\ProvisionStoreAction;

$result = app(ProvisionStoreAction::class)->execute([
    'name' => 'Acme',
    'domain' => 'acme.test',
    'username' => 'admin_acme',
    'email' => 'admin@acme.test',
]);
```

Use the lifecycle guide to wire the tenant model, add domains, or enable
managed storefronts. Managed storefronts need a dedicated `storefronts`
worker and an existing runtime network.

## Further reading

[Tenant wiring, store operations, and managed storefronts](docs/store-lifecycle.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-store`.

## License

MIT. See [LICENSE](LICENSE).
