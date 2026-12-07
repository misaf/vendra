# Vendra Multimedia API

Read-only API Platform resources for Vendra media records.

## Features

- `GET /api/content/multimedia`
- Individual media record retrieval
- MIME type filtering and pagination
- A public `url` for each asset; local storage URLs are relative to the API host

The asset DTO intentionally omits storage paths and other internal details.
Other API modules use stable resource references and do not depend on this package.

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-multimedia-api
```

The service provider registers the resource and provider automatically.

## Usage

Use `GET /api/content/multimedia` to browse the media available to the
current tenant. Use `GET /api/content/multimedia/{id}` for one asset and
resolve relative asset URLs against the API host.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-multimedia-api`.

## License

MIT. See [LICENSE](LICENSE).
