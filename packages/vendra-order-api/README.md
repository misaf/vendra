# Vendra Order API

API Platform resources for the Vendra Order module: customers read their own
orders and convert their cart into one through a single checkout operation.

Cancellation stock restoration belongs to `Misaf\VendraOrder\Listeners\RestockCancelledOrder`, using the shared `StockRestorer` contract and Product’s adapter. This API package does not register a stock listener. Cancellation works with Order and Product installed even when Order API is absent.

## Features

| Method | URI | Description |
| --- | --- | --- |
| `GET` | `/api/sales/orders` | Orders placed by the authenticated customer |
| `GET` | `/api/sales/orders/{id}` | One order owned by the authenticated customer |
| `POST` | `/api/sales/checkout` | Convert the customer's cart into an order |

All operations require `auth:sanctum`.

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-order-api
php artisan vendor:publish --tag=vendra-order-api-migrations
php artisan migrate
```

The service provider registers the resources and processors automatically.
The Vendra monorepo already includes the checkout migration.

## Usage

### Checkout

Send the cart token and requested delivery details to `POST /api/sales/checkout`.

Send an optional `Idempotency-Key` header and reuse it with the same checkout
payload when retrying an uncertain submission. Keys are scoped to the current
tenant and customer. A successful replay returns HTTP 201 and the original order
number. A different payload with the same committed key returns HTTP 409.
Failed checkouts leave the key available for another attempt. Keys must contain
1 to 255 printable ASCII characters without spaces or commas.

```json
{
  "cartToken": "8f0e…",
  "currencyCode": "USD",
  "gateway": "bank-transfer",
  "paymentReference": "TRF-8891",
  "cardMessage": "Happy birthday.",
  "recipientName": "Nasrin K.",
  "addressId": 7,
  "latitude": 35.7219,
  "longitude": 51.3347,
  "deliveryDate": "2026-10-02",
  "deliverySlotId": 3
}
```

Prices are never taken from the request. The processor reads the product name,
price and stock from `misaf/vendra-product` and snapshots them onto the order,
so a client cannot dictate what it pays. The same holds for delivery: the fee
comes from the `misaf/vendra-delivery` band the dropped pin falls in, and the
delivery is scheduled on the order. An address that band prices by hand is
refused rather than charged a guessed fee. Without a pin the order is placed
with a zero delivery amount and nothing is scheduled. `addressId` must belong
to one of the caller's own profiles.

### Checkout and stock

Checkout locks the cart before loading its current items and commits the order, cart clearing, and delivery together. Invalid delivery slots, addresses, or booking dates leave the cart intact. Products must belong to an active category, matching catalog visibility; eligibility and unit prices come from `ProductPurchaseQuoter` in `vendra-product`, which loads the whole cart's products in one query. Checkout then takes the ordered stock through `DeductProductStockAction` in the same transaction, refusing the cart with `out_of_stock` if another checkout took it first, and records `stock_deducted` on the order. `Misaf\VendraOrder\Listeners\RestockCancelledOrder` returns the stock through the shared `StockRestorer` contract when the order is cancelled, only for orders with that flag, and clears it afterwards; this listener is registered by Order, independently of the API.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-order-api`.

## License

MIT. See [LICENSE](LICENSE).
