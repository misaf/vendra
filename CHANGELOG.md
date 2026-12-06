# Changelog

## Unreleased

### Fixed

- Installed Git in the Docker vendor stage so Composer source dependencies can be fetched during image builds. [#139](https://github.com/misaf/vendra/pull/139)

### Maintenance

- Enabled push-triggered backports that verify the upstream merge and documented how to verify a labeled backport. [#142](https://github.com/misaf/vendra/pull/142), [#144](https://github.com/misaf/vendra/pull/144)
- Shortened automatic backport pull request titles to use the target branch as the prefix. [#150](https://github.com/misaf/vendra/pull/150)

[Compare v2.0.0 with 2.x](https://github.com/misaf/vendra/compare/v2.0.0...2.x)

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
