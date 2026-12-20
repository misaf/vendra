---
name: vendra-order-api-development
description: "Create, modify, review, or test the Vendra Order API module in packages/vendra-order-api. Use for OrderResource, OrderLine, CheckoutResource, PlaceOrderProcessor, CheckoutAction, OrderMapper, OrderLinksHandler, CustomerOrderPolicy, the /sales/orders and /sales/checkout endpoints, order MCP tools, checkout validation rules, or API serialization of orders."
---

# Vendra Order API

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-order-api` and `composer stan`.

Use this skill with `laravel-best-practices` for Laravel PHP and `pest-testing` when tests change.

## Module Boundary

Treat `packages/vendra-order-api` as the HTTP and MCP surface of `misaf/vendra-order`.

- Use namespace `Misaf\VendraOrderApi`.
- Keep DTOs in `src/ApiResource`, providers/processors/mappers in `src/State`, validation rules in `src/Http/Requests`, and authorization in `src/Policies`.
- Keep order persistence, lifecycle states, permissions, and administration in `misaf/vendra-order`.
- Keep catalog ownership in `misaf/vendra-product`; read from it, never write to it.
- Keep delivery zones, slots, and fees in `misaf/vendra-delivery`.
- Keep dependencies explicit and request approval before introducing new packages.

## Domain Standards

- Serialize amounts as integers in minor units alongside the order's `currencyCode`.
- Serialize the order status as its state morph name, not a class name.
- Serialize each line's localized `name` snapshot; never re-read the current catalog name for a placed order.
- Resolve prices, names, and stock through `CheckoutAction`. Keep `PlaceOrderProcessor` responsible for authenticated input, validation responses, and serialization.
- Return field validation errors for an unknown cart, an empty cart, an unsupported sellable type, a missing price, insufficient stock, or an unavailable gateway.
- Delegate the write itself to `PlaceOrderAction` so the whole conversion stays in one transaction.
- Keep any checkout request claim and its order link in that same transaction. Replay a matching committed key before cart validation and return HTTP 409 for conflicting payloads.
- Use final classes, readonly DTOs, explicit types, PHPDoc generics, and `declare(strict_types=1)`.

## Testing And Verification

- Cover ownership scoping, unauthenticated access, successful checkout, and each validation failure.
- Assert that a placed order snapshots the catalog price rather than any client-supplied value.
- Run `php artisan test --compact packages/vendra-order-api/tests`.
- Run `vendor/bin/pint --dirty --format agent` after changing PHP files.
