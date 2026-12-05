# Vendra Product API

Read-only API Platform resources for the Vendra product catalog.

## Features

- `GET /api/catalog/product-categories`
- `GET /api/catalog/products`
- `GET /api/catalog/featured-products`
- `GET /api/catalog/product-stock`
- `GET /api/catalog/product-stock/{id}`
- `GET /api/catalog/product-prices`
- Read-only category, pricing, multimedia, and optional attribute-value relationships

Dedicated DTO resources expose translated catalog data and stable references for groups, prices, multimedia, and optional attribute options. Providers own Eloquent querying, filters, and pagination.

The featured collection returns the current tenant's public products with a
featured position. It sorts by position, then by product ID for ties. Sold-out
products keep their place with `inStock: false`, so storefronts can hide them.

Category multimedia includes square responsive candidates and a locale-keyed
`alt` map when returned inline. An asset's localized alt values override the
category name for their matching languages.

An active promotion exposes `compareAtMinorAmount` in the price's currency and
optional ISO 8601 `saleStartsAt` and `saleEndsAt` timestamps. The start is
inclusive, the end exclusive, and omitted dates leave the window open on that
side. Regular prices, scheduled promotions, and expired promotions return
null promotion fields.

The stock endpoints return the product `id`, `inStock`, and `quantity` for
the current tenant's public products, including products that are sold out.
Match the stock `id` to the product `id` from the catalog. The collection
is paginated in ascending ID order and supports an optional `categoryId`
filter.

## Requirements

- PHP 8.4+
- Laravel 13
- `misaf/vendra-api`
- `misaf/vendra-multimedia-api`
- `misaf/vendra-product`
- `misaf/vendra-support`

## Installation

```bash
composer require misaf/vendra-product-api
```

The service provider registers the resources and provider automatically.

## Testing

Run the package checks from the project root:

```bash
php artisan test --compact --testsuite=vendra-product-api
composer stan
```

## License

MIT. See [LICENSE](LICENSE).

### Product reviews

`GET /api/catalog/product-reviews?productId={id}` lists published reviews for a visible catalog product. Each review contains a rating from 1 to 5 and an optional map of localized review text. `GET /api/catalog/product-reviews/{id}` returns a published review.

Product responses include `reviewCount` and `averageRating` for published reviews. Products without published reviews return a count of zero and a null average. Store administrators moderate reviews in the product editor. Existing stores can make review permissions available to custom roles with `php artisan vendra-product:seed <tenant> permission-policies`.
