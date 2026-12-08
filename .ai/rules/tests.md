---
paths:
  - 'tests/**'
  - 'packages/*/tests/**'
  - 'phpunit.xml'
---

# Host and package tests

Run package tests, static analysis and formatting from the host root. Use
`php artisan test --parallel --compact --testsuite=vendra-<name>` for one package.
See [CONTRIBUTING.md](../../CONTRIBUTING.md#run-checks) for the other checks.

Write Pest cases with `it()` and group related cases with `describe()`.
`phpunit.xml` registers one suite per package. `tests/Pest.php` binds the host
`Tests\TestCase` to host and package Feature paths only. Keep Unit tests
framework-free. Cover package behavior, contracts and edge cases through existing test entry points. Container, config, facade, Eloquent, translation,
Filament/Livewire and database tests belong in Feature.

Provider-agnostic packages use `vendra-testing` helpers such as
`createTestTenant()`, `makeCurrentTestTenant()`, `testTenantModel()`,
`createTestUser()`, `testUserModel()` and `vendraTestingModelFactory()`.
`PackageManifestConsistencyTest` checks this, with exceptions for the tenancy
engine and packages that use that provider in source. Package tests must
declare a direct runtime dependency for Vendra modules they import outside
their own package.

When a tenant-aware Filament test creates records for a second tenant, call
both `Filament::setTenant()` and `switchToTestTenant()`, then restore both
contexts. Filament's creation observer uses the panel's current tenant.

Host storefront tests use `fakeDockerEngine()` from `tests/Pest.php` for the
stateful Laravel Docker Engine transport. Include `Id` and `Name` in inspect
payloads. For package-specific testing, use the owning package's Boost skill.
