# Changelog

## v2.0.2 - 2026-12-10

### Fixed

- Retrying a completed checkout with the same idempotency key and payload returns the original order without deducting stock again. [#245](https://github.com/misaf/vendra/pull/245)

### Security

- Update frontend build dependencies to address npm security advisories. [#246](https://github.com/misaf/vendra/pull/246)

[Compare v2.0.1 with v2.0.2](https://github.com/misaf/vendra/compare/v2.0.1...v2.0.2)

## v2.0.1 - 2026-12-08

### Fixed

- Install Git in the Docker vendor stage so Composer can fetch source-only dependencies. [#139](https://github.com/misaf/vendra/pull/139)
- Use Node.js 24 for Docker frontend assets and run the locked npm install and production build in CI. [#231](https://github.com/misaf/vendra/pull/231)
- Reserve the shared Docker `latest` tag for stable 3.x releases while preserving version-specific images. [#232](https://github.com/misaf/vendra/pull/232)

### Maintenance

- Run container validation on pushes to this branch. [#230](https://github.com/misaf/vendra/pull/230)
- Publish split packages to the 2.x branches. [#156](https://github.com/misaf/vendra/pull/156)
- Retire outbound backports to the end-of-life 1.x line. [#216](https://github.com/misaf/vendra/pull/216), [#219](https://github.com/misaf/vendra/pull/219)

[Compare v2.0.0 with v2.0.1](https://github.com/misaf/vendra/compare/v2.0.0...v2.0.1)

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
