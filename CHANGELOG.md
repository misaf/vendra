# Changelog

## Unreleased

Changes since v1.12.3 on the 1.x release line. The December 5 snapshot also served as the v2.0.0 starting point.

### Added

- Added order checkout, delivery options, customer wishlists, and storefront inquiries, with separate API packages.
- Added tenant-scoped newsletter subscriptions through the storefront API.
- Added store domain aliases, per-store locale, timezone and currency defaults, and a storefront image catalog.
- Added reseller wallet credit, self-service plan changes, tax invoices, and plan usage and capacity checks.

### Changed

- Consolidated console and reseller authentication on the shared user model. Each reseller has one main account. Console accounts require two-factor authentication, and resellers can opt in.
- Moved storefront provisioning to the Laravel Docker Engine integration. Store runtime operations run on the storefront worker.
- Updated Laravel and Filament dependencies, republished Filament assets, and consolidated required CI results into one summary check.

### Fixed

- Reject checkout for expired carts or nonpositive quantities and restore stock on cancellation without requiring the order API package.
- Hardened storefront recovery, store and billing suspension, administrator access, and tenant media isolation.

[Compare v1.12.3 with 1.x](https://github.com/misaf/vendra/compare/v1.12.3...1.x)

## v1.12.3 and v1.12.2 - 2026-08-23

- Updated email validation and emailable dependencies to v1.4.3. Both tags point to the same commit.

## v1.12.1 - 2026-08-23

- Fixed Docker startup when the first tenant lookup returns no result and quieted warnings when reading double-quoted dotenv values.

## v1.12.0 - 2026-08-23

- Raised the PHP requirement to 8.4 and centralized package development tooling in the host app.
- Added localized rich-text API responses, resource-tag filtering for OpenAPI documentation, and an opt-out from managed storefront provisioning.

[Earlier tags](https://github.com/misaf/vendra/tags)
