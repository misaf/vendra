# Vendra Language

Tenant-aware language catalogs and database-backed translation lines for Vendra applications.

## Features

- A platform locale catalog backed by Symfony Intl and ICU
- Per-tenant enabled languages with exactly one default and sortable display order
- Platform languages and translation overrides for Console, separate from store rows
- Locale-specific database overrides powered by `spatie/laravel-translation-loader`
- A global Filament language switcher
- An optional bridge to `misaf/vendra-localization`

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-language
php artisan vendor:publish --tag=vendra-language-migrations
php artisan migrate
```

Optionally publish the configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-language-config
php artisan vendor:publish --tag=vendra-language-translations
```

The service provider and Filament plugin are discovered automatically.

## Usage

Install a locale from the searchable Languages resource and mark it active.
The first enabled language becomes the default. Changing the default clears
the previous default for that tenant. Use the Translations resource to override
a string for a specific locale.

## Further reading

[Locale catalogs, overrides, and the localization bridge](docs/language-management.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-language`.

## License

MIT. See [LICENSE](LICENSE).
