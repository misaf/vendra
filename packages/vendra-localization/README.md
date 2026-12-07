# Vendra Localization

Request locale resolution for Laravel applications.

## Features

- `SetLocale` middleware that resolves the request locale, calls `App::setLocale()`, and sets the `Content-Language` and `Vary` response headers
- Config-driven resolver chain: the first resolver that produces a locale wins
- Built-in resolvers for the `Accept-Language` header, query string, route parameter, and authenticated user (including Laravel's `HasLocalePreference` contract)
- Validates the resolved locale against the supported locales, matching region variants (`fr-CA` matches a supported `fr`)
- Falls back to `app.fallback_locale` whenever the resolved locale is missing or unsupported
- Sends `Vary: Accept-Language` only when the locale actually derives from the header
- Optional syncing of the resolved locale to `Carbon` dates and the `Number` helper

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-localization
```

Publish the config file:

```bash
php artisan vendor:publish --tag=vendra-localization-config
```

The service provider is auto-registered.

## Usage

Add `Misaf\VendraLocalization\Http\Middleware\SetLocale` to the routes that
should negotiate a locale. Configure the resolver order and supported locales
in `config/vendra-localization.php`. The middleware checks the first resolved
value against the supported locales and uses the application's fallback if
the chain returns no value or an unsupported locale.

## Further reading

[Configuring resolver chains and writing custom resolvers](docs/locale-resolution.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-localization`.

## License

MIT. See [LICENSE](LICENSE).
