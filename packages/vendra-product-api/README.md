# Vendra Product API

Read-only API Platform resources for the Vendra product catalog.

## Features

- `GET /api/catalog/product-categories`
- `GET /api/catalog/products`
- `GET /api/catalog/product-prices`
- Read-only category, pricing, multimedia, and optional attribute-value relationships

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-product-api
```

The service provider registers the resources and provider automatically.

## Usage

Use `GET /api/catalog/products` for the public catalog and
`GET /api/catalog/products/{id}` for a product. Use
`GET /api/catalog/product-prices` to read prices for the catalog. Responses
include translated data and stable references for categories, prices,
multimedia, and optional attribute values.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-product-api`.

## License

MIT. See [LICENSE](LICENSE).
