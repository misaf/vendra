# Changelog

## v3.0.2 - 2026-12-10

### Fixed

- Configure provisioned Design System storefronts to use the tenant’s live Laravel catalog. Private API certificates can be trusted through a read-only public CA mount. [#243](https://github.com/misaf/vendra/pull/243)

### Upgrade note

- Legacy florist images are no longer supported. Before redeploying a storefront, select a compatible Design System image that serves the configured health endpoint. This update does not automatically change the saved image selection or apply Console store name, contact, and location settings to the storefront. [#243](https://github.com/misaf/vendra/pull/243), [#244](https://github.com/misaf/vendra/issues/244)

### Security

- Update frontend build dependencies to address npm security advisories. [#240](https://github.com/misaf/vendra/pull/240)

### Maintenance

- Test checkout concurrency and tenant queue isolation against MySQL and Redis in CI. [#239](https://github.com/misaf/vendra/pull/239)
- Skip install scripts and keep auditing enabled for local npm installs. [#241](https://github.com/misaf/vendra/pull/241)
- Update the GitHub Actions setup dependency used by affected-version triage. [#242](https://github.com/misaf/vendra/pull/242)

[Compare v3.0.1 with v3.0.2](https://github.com/misaf/vendra/compare/v3.0.1...v3.0.2)

## v3.0.1 - 2026-12-08

### Fixed

- Install Git in the Docker vendor stage so Composer can fetch source-only dependencies. [#138](https://github.com/misaf/vendra/pull/138)
- Use Node.js 24 for Docker frontend assets and run the locked npm install and production build in CI. [#222](https://github.com/misaf/vendra/pull/222)
- Reserve the shared Docker `latest` tag for stable 3.x releases while preserving version-specific images. [#221](https://github.com/misaf/vendra/pull/221)

### Maintenance

- Run container validation on pushes to this branch. [#220](https://github.com/misaf/vendra/pull/220)
- Refresh locked Composer dependencies. [#151](https://github.com/misaf/vendra/pull/151), [#169](https://github.com/misaf/vendra/pull/169)
- Simplify split-package publishing for 3.x releases. [#161](https://github.com/misaf/vendra/pull/161)
- Keep automatic backports to supported release branches and retire 1.x. [#137](https://github.com/misaf/vendra/pull/137), [#215](https://github.com/misaf/vendra/pull/215)

[Compare v3.0.0 with v3.0.1](https://github.com/misaf/vendra/compare/v3.0.0...v3.0.1)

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
