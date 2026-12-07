# Vendra Cart API

Authenticated API Platform resources for tenant-scoped Vendra carts.

## Features

- Read-only cart collection and detail endpoints
- Cart items exposed only through their parent cart relationship
- Tenant scope inherited from the parent cart query

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-cart-api
```

## Usage

Send an authenticated `GET /api/sales/carts` request for the current owner’s
carts. Cart lines are embedded in each cart response.

The package registers `/api/sales/carts`. Cart lines are embedded DTOs rather
than standalone resources. Sanctum authentication, the resource policy, owner
query constraints, and the domain model's tenant scope protect every operation.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-cart-api`.

## License

MIT. See [LICENSE](LICENSE).
