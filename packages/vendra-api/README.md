# Vendra API

Shared API Platform infrastructure for Vendra domain API modules.

## Features

- A reusable Eloquent provider with filtering and pagination
- Transport-only resource references for cross-package relationships
- Shared API Platform package wiring
- Domain- and tenant-provider-agnostic foundations

## Requirements

PHP 8.4+ and Laravel 13 with API Platform for Laravel 5.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-api
```

The service provider is auto-registered.

## Usage

Use the shared Eloquent provider in a domain API module for filtering and
pagination. Define the DTO resources and domain-specific operations in that
module. The Vendra host serves its OpenAPI document at `/api/docs`.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-api`.

## License

MIT. See [LICENSE](LICENSE).
