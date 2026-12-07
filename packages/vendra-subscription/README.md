# Vendra Subscription

Generic plans and polymorphic subscriptions for Vendra applications.

## Features

- Defines plans with periods, pricing, trials, grace windows, feature entitlements, and usage limits
- Stores price and currency snapshots for each subscription period
- Persists provider-neutral subscription payment operations with stable idempotency keys and lifecycle states
- Supports any Eloquent subscriber through a polymorphic relationship and the `SubscriptionSubscriber` contract
- Enforces one active subscription per subscriber
- Provides pending-payment, active, past-due, lapsed, and expiry-reminder lifecycle primitives
- Runs a durable, retriable payment engine — queued collection (`ProcessSubscriptionPayment`), idempotent charge/retrieve, and reconciliation
- Emits lifecycle events (`SubscriptionPaymentPaid`/`Failed`, `SubscriptionActivated`, `SubscriptionCancelled`, `SubscriptionExpiringSoon`, `SubscriptionGraceExpired`, `SubscriptionInvoiceIssued`) for host reactions
- Adds the platform's tax to every charge and issues a numbered PDF invoice for each paid one

The engine is subscriber-agnostic: subscribe, activate, charge, and enforce all operate through the `SubscriptionSubscriber` contract and never reference a concrete subscriber. Subscriber-specific reactions — the concrete subscriber model, quota enforcement, provisioning, and contact notifications — belong to the host application, which implements the contract and subscribes to the engine's events. Suspending and reactivating a subscriber's units goes through the `SubscriptionUnitSuspender` contract; the package that owns the units binds it, and the default touches nothing. Provider adapters implement the `SubscriptionCharger` contract exposed by `misaf/vendra-support`; they must never collect more than once for the same idempotency key and financial payload.

Subscription and subscription payment statuses are constrained to their persisted domain enums.

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-subscription
php artisan vendor:publish --tag=vendra-subscription-migrations
php artisan migrate
```

The host application defines the inverse `morphMany` relationship and registers stable morph aliases for its subscriber models.

## Usage

Implement `SubscriptionSubscriber` on the host’s subscriber model, define
the inverse polymorphic relationship, and call `SubscribeAction` to start a
period. Bind a `SubscriptionCharger` to collect payments with the provided
idempotency key and payload. Schedule enforcement and payment recovery as
described in the billing guide.

## Further reading

[Plan changes, charge recovery, tax, and invoices](docs/billing-lifecycle.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-subscription`.

## License

MIT. See [LICENSE](LICENSE).
