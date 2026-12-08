# Vendra Custom Page API

Read-only API Platform resources for Vendra custom pages.

## Features

- `GET /api/content/custom-page-categories`
- `GET /api/content/custom-pages`
- Read-only category, page, and multimedia relationships

Dedicated DTO resources expose translated content and stable section or asset references. Providers own Eloquent querying, active visibility, filtering, and pagination.

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-custom-page-api
```

The service provider registers the resources and provider automatically.

## Usage

Use `GET /api/content/custom-pages` for the collection and
`GET /api/content/custom-pages/{id}` for a single active page.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-custom-page-api`.

## License

MIT. See [LICENSE](LICENSE).
