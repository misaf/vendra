# Vendra Multimedia API

Read-only API Platform resources for Vendra media records.

## Features

- `GET /api/content/multimedia`
- Individual media record retrieval
- MIME type filtering and pagination
- A public `url` for each asset; local storage URLs are relative to the API host

The asset DTO intentionally omits storage paths and other internal details.
Other API modules use stable resource references and do not depend on this package.

Public assets can include `imageCandidates` with `kind`, `url`, `width`, and
`height`. The catalog uses `category-square` for responsive category photos
and `counter-display` for 2400-pixel product photos. Media without these
conversions continues to expose its original URL and existing conversion data.
Localized alternative text is exposed in the `alt` map when available.

## Requirements

- PHP 8.4+
- Laravel 13
- `misaf/vendra-api`
- `misaf/vendra-multimedia`

## Installation

```bash
composer require misaf/vendra-multimedia-api
```

The service provider registers the resource and provider automatically.

## Testing

Run the package checks from the project root:

```bash
php artisan test --compact --testsuite=vendra-multimedia-api
composer stan
```

## License

MIT. See [LICENSE](LICENSE).
