# Vendra Currency

Tenant-aware currency management for Vendra applications.

## Features

- Catalog of installable currencies: ISO 4217 fiat (via `moneyphp/money`) and crypto currencies (via `moneyphp/crypto-currencies`)
- Enable/disable installed currencies per tenant with a single enforced default currency
- Money formatting through `cknow/laravel-money`
- Filament resource on the `admin` panel

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-currency
php artisan vendor:publish --tag=vendra-currency-migrations
php artisan migrate
```

Optional configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-currency-config
php artisan vendor:publish --tag=vendra-currency-translations
```

The service provider and Filament plugin are auto-registered.

## Usage

Open **Currencies** in the Filament Sales cluster to install fiat or crypto
currencies, reorder them, and choose a single default for the tenant.

Install USD in code.

```php
use Misaf\VendraCurrency\Models\Currency;
use Misaf\VendraCurrency\Support\CurrencyRegistry;

$currency = Currency::query()->create([
    'code' => 'USD',
    'name' => CurrencyRegistry::nameFor('USD'),
    'symbol' => '$',
    'decimal_places' => CurrencyRegistry::minorUnitFor('USD'),
    'type' => CurrencyRegistry::typeFor('USD'),
    'is_default' => true,
]);
```

Call `$currency->formatAmount(1050)` to format minor units, or
`$currency->money(1050)` to get a money object. Use
`SetDefaultCurrencyAction` to change the current default.

Console uses a separate platform catalog for plan prices and reseller wallets.
Outside tenant context, the management actions and currency resolver use
platform rows. Use `Currency::query()->platform()` to explicitly query them.
The platform seed installs USD for the seeded plans.

The shared resolver returns defaults when a provider or catalog is unavailable,
including while tables await migration. Unexpected failures are reported
before returning defaults.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-currency`.

## License

MIT. See [LICENSE](LICENSE).
