# Vendra Inquiry API

API Platform resource for sending storefront contact forms to Vendra Inquiry.

## Features

| Method | URI | Description |
| --- | --- | --- |
| `POST` | `/api/support/inquiries` | Send a contact enquiry to the store |

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-inquiry-api
```

The service provider registers the resources and processors automatically.

## Usage

Send a JSON body to `POST /api/support/inquiries`.

```json
{
  "name": "Nasrin K.",
  "email": "nasrin@example.com",
  "message": "Two weddings in Mordad \u2014 do you still have dates?",
  "phone": "+98 21 8877 0134",
  "occasion": "wedding",
  "preferredLocale": "fa"
}
```

The public endpoint accepts up to 10 requests a minute and returns HTTP 204
on success. The source is always `storefront`. Omit `preferredLocale` to use
the request's preferred language. An optional `occasion` must match one of
the store's configured slugs. Invalid input returns HTTP 422.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-inquiry-api`.

## License

MIT. See [LICENSE](LICENSE).
