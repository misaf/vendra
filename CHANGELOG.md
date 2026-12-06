# Changelog

## Unreleased

### Maintenance

- Added affected-version triage and label-driven backport pull requests with dynamic release branch discovery. [#130](https://github.com/misaf/vendra/pull/130), [#132](https://github.com/misaf/vendra/pull/132), [#133](https://github.com/misaf/vendra/pull/133)
- Enabled verified push-triggered backports on master, documented how to verify labeled backports, and shortened automatic pull request title prefixes. [#141](https://github.com/misaf/vendra/pull/141), [#143](https://github.com/misaf/vendra/pull/143), [#148](https://github.com/misaf/vendra/pull/148)
- Made lint part of the CI summary and consolidated the formatting checks. [#128](https://github.com/misaf/vendra/pull/128)

[Compare v3.0.0 with master](https://github.com/misaf/vendra/compare/v3.0.0...master)

## v3.0.0 - 2026-12-05

### Breaking changes

- Reseller accounts now use email addresses for registration, account replacement, display, and lookup. Remove the username argument from reseller creation and account replacement integrations. Use a reseller ID or account email with `vendra-reseller:provision-store --reseller`. Store administrator usernames are still required during provisioning. The upgrade migration clears legacy reseller usernames. [#126](https://github.com/misaf/vendra/pull/126)

### Added

- Added catalog compare-at pricing and sale dates, curated products, trust seals, and a compact stock refresh endpoint. [#115](https://github.com/misaf/vendra/pull/115), [#116](https://github.com/misaf/vendra/pull/116), [#117](https://github.com/misaf/vendra/pull/117), [#118](https://github.com/misaf/vendra/pull/118)
- Added moderated product reviews, private customer media uploads, and square category and large storefront image variants. [#120](https://github.com/misaf/vendra/pull/120), [#121](https://github.com/misaf/vendra/pull/121), [#125](https://github.com/misaf/vendra/pull/125)
- Added consented storefront analytics ingestion and expiring counter cart handoffs. [#119](https://github.com/misaf/vendra/pull/119), [#124](https://github.com/misaf/vendra/pull/124)

### Changed

- Standardized Filament status and boolean components and extracted custom resource actions. [#122](https://github.com/misaf/vendra/pull/122), [#123](https://github.com/misaf/vendra/pull/123), [#127](https://github.com/misaf/vendra/pull/127)
- Added GPG signature and source tree verification for the package tags checked by the 3.x release workflow. [Release workflow change](https://github.com/misaf/vendra/commit/9fdf84e139b41fa6ead89c87197b33dad9015176)

### Fixed

- Repeated checkout requests with the same idempotency key can recover the committed result. [#114](https://github.com/misaf/vendra/pull/114)

[Compare v2.0.0 with v3.0.0](https://github.com/misaf/vendra/compare/v2.0.0...v3.0.0)

## v2.0.0 - 2026-12-05

### Added

- Added order checkout, delivery options, customer wishlists, storefront inquiries, and tenant-scoped newsletter subscriptions.
- Added store domain aliases, per-store settings, the storefront image catalog, and storefront operations in the console.
- Added reseller wallet credit, self-service plan changes, PDF tax invoices, and plan limit enforcement.

### Changed

- Consolidated console and reseller authentication on the shared user model. Resellers have one main account, with username-based identification in this release.
- Moved storefront provisioning to the Laravel Docker Engine integration and isolated runtime operations on the storefront worker.
- Refreshed Laravel and Filament dependencies and assets and consolidated CI into one summary check.

### Fixed

- Reject checkout for expired carts or nonpositive quantities and restore stock on cancellation without requiring the order API package.
- Hardened tenant isolation for media and attributes and improved store provisioning and suspension recovery.

[Compare v1.12.3 with v2.0.0](https://github.com/misaf/vendra/compare/v1.12.3...v2.0.0)

## v1.12.3 and v1.12.2 - 2026-08-23

- Updated email validation and emailable dependencies to v1.4.3. Both tags point to the same commit.

## v1.12.1 - 2026-08-23

- Fixed Docker startup when the first tenant lookup returns no result and quieted warnings when reading double-quoted dotenv values.

## v1.12.0 - 2026-08-23

- Raised the PHP requirement to 8.4 and centralized package development tooling in the host app.
- Added localized rich-text API responses, resource-tag filtering for OpenAPI documentation, and an opt-out from managed storefront provisioning.

[Earlier tags](https://github.com/misaf/vendra/tags)
