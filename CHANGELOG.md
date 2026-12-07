# Changelog

## Unreleased

### Fixed

- Installed Git in the Docker vendor stage so Composer source dependencies can be fetched during image builds. [#138](https://github.com/misaf/vendra/pull/138)

### Maintenance

- Refreshed Composer dependencies and removed the explicit Git repository overrides for the Docker Engine packages. [#151](https://github.com/misaf/vendra/pull/151)
- Added affected-version triage and automatic backport pull requests. Backports discover release branches dynamically, verify pushed merges, and use the target branch as the title prefix. [#130](https://github.com/misaf/vendra/pull/130), [#132](https://github.com/misaf/vendra/pull/132), [#133](https://github.com/misaf/vendra/pull/133), [#137](https://github.com/misaf/vendra/pull/137), [#147](https://github.com/misaf/vendra/pull/147)
- Made lint part of the CI summary and consolidated the formatting checks. [#128](https://github.com/misaf/vendra/pull/128)

[Compare v3.0.0 with 3.x](https://github.com/misaf/vendra/compare/v3.0.0...3.x)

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
