# Vendra Multimedia API

API Platform resources for public assets and private customer uploads.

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

## Customer uploads

Use `POST /api/customer/media` with a multipart `file` part and the normal
storefront customer authentication. The active tenant's customer can upload
JPEG, PNG, or WebP images up to 5 MiB and 4096 pixels per side. The response
contains an opaque UUID as `id`, along with `mimeType` and `bytes`.

Use `GET /api/customer/media/{id}` to read metadata for an upload owned by the
authenticated customer in the active tenant. The original and its conversions
are stored on the private local disk. The UUID can be passed as a media
reference without giving another customer access to the file.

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
