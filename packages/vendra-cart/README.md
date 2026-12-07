# Vendra Cart

Tenant-aware carts for Vendra applications, with guest UUID tokens, optional
polymorphic owners, polymorphic sellables, quantities, metadata, expiration,
Filament administration, permissions, and demo-content seeding.

## Features

- Guest carts identified by UUID tokens
- Optional polymorphic owners and polymorphic sellable items
- Quantity, metadata, and expiration tracking
- Tenant-aware Filament administration and permission seeding
- Scheduled pruning of expired carts

The cart module stores counter handoff selections as short-lived,
tenant-scoped records. Tokens are persisted as hashes. The scheduled cart
pruning command also removes expired handoffs.

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-cart
php artisan vendor:publish --tag=vendra-cart-migrations
php artisan migrate
```

Optionally publish the configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-cart-config
php artisan vendor:publish --tag=vendra-cart-translations
```

## Usage

Use `AddCartItemAction` to add a sellable model to an existing cart.

```php
use Misaf\VendraCart\Actions\AddCartItemAction;

$item = app(AddCartItemAction::class)->execute($cart, $product, quantity: 2);
```

The Filament Sales cluster lets administrators view and delete carts.

How long a new cart lives is a store setting (`Settings\CartSettings`), edited
on the cart settings page; leave it empty to create carts without an expiry.
Expired carts are pruned daily by default. Change the schedule in the
published configuration or run `php artisan vendra-cart:prune-expired`
manually. `expired()` selects carts whose expiry has passed. `unexpired()`
includes carts with a future expiry or no expiry.

Demo seeders use bundled JSON fixtures in production and when their declared factory classes are unavailable. Local monorepo development continues to use factories when they are autoloadable.

Adding an item locks the cart before its items, sharing the lock order used by checkout so additions cannot race with cart conversion.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-cart`.

## License

MIT. See [LICENSE](LICENSE).
