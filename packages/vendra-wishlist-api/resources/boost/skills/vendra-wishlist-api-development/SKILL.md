---
name: vendra-wishlist-api-development
description: "Create, modify, review, or test the Vendra Wishlist API module in packages/vendra-wishlist-api. Use for WishlistResource, SavedItemResource, SavedItem, SaveWishlistItemProcessor, ForgetWishlistItemProcessor, WishlistMapper, WishlistLinksHandler, CustomerWishlistPolicy, the /customers/wishlists and /customers/saved-items endpoints, wishlist MCP tools, or API serialization of saved selections."
---

# Vendra Wishlist API

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-wishlist-api` and `composer stan`.

Use this skill with `laravel-best-practices` for Laravel PHP and `pest-testing` when tests change.

## Module Boundary

Treat `packages/vendra-wishlist-api` as the HTTP and MCP surface of `misaf/vendra-wishlist`.

- Use namespace `Misaf\VendraWishlistApi`.
- Keep DTOs in `src/ApiResource`, providers/processors/mappers in `src/State`, validation rules in `src/Http/Requests`, and authorization in `src/Policies`.
- Keep wishlist persistence, idempotent saving, permissions, and administration in `misaf/vendra-wishlist`.
- Keep catalog ownership in `misaf/vendra-product`; read from it, never write to it.
- Keep carts, orders, and checkout out entirely.
- Keep dependencies explicit and request approval before introducing new packages.

## Domain Standards

- Delegate writes to `AddWishlistItemAction`; the API layer resolves the list, checks the catalog, and maps the answer.
- Keep saving idempotent from the caller's point of view: a second save answers the same list, not an error.
- Scope every read and every delete to the authenticated owner.
- Serialize `savedAt` as an ISO-8601 timestamp and keep item metadata opaque.
- Use final classes, readonly DTOs, explicit types, PHPDoc generics, and `declare(strict_types=1)`.

## Testing And Verification

- Cover ownership scoping, unauthenticated access, saving, saving twice, an unknown sellable, forgetting, and forgetting somebody else's item.
- Run `php artisan test --compact packages/vendra-wishlist-api/tests`.
- Run `vendor/bin/pint --dirty --format agent` after changing PHP files.
