## Vendra Testing

The `misaf/vendra-testing` package provides shared Pest testing utilities reused across Vendra module test suites.

- Keep shared testing code inside `packages/vendra-testing` using the `Misaf\VendraTesting` namespace.
- This package owns reusable test helpers such as custom `Expectations` (e.g. sorted translation-key expectations) and `TranslationParity` helpers.
- This package also owns the provider-agnostic test helpers in `src/Helpers.php` (files-autoloaded): `testTenantModel()`, `createTestTenant()`, `makeCurrentTestTenant()`, `switchToTestTenant()`, `currentTestTenant()`, `forgetCurrentTestTenant()` resolve tenancy through the `misaf/vendra-support` contracts (`TenantResolver`, `TenantAwareness`), and `testUserModel()` / `createTestUser()` resolve the user model from `auth.providers.users.model`. They no-op (returning null) when tenancy is disabled.
- `makeCurrentTestTenantWithFeatures()` establishes deterministic Pennant state, and `setUpFilamentAdminTestContext()` boots a configured admin panel, user, role, tenant, resources, and feature set without importing a concrete permission package.
- `toSortByEverySortableColumn()` verifies every sortable Livewire table column in ascending order and, by default, descending order.
- **Module test suites must use these helpers instead of importing `Misaf\VendraTenant`.** Only `vendra-tenant` tests may import the concrete provider; the root `tests/Feature/PackageManifestConsistencyTest.php` guard enforces this.
- Keep helpers generic and module-agnostic: no single module's domain models, and no concrete tenant provider (`Misaf\VendraTenant`) references. `misaf/vendra-support` is the one sanctioned dependency — everything derives from its contracts. Utilities must work whether or not a tenant provider is installed.
- Keep expectation and helper signatures stable — they are consumed by many module test suites; changing them ripples widely.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraTesting')->not->toUse('Misaf\VendraTenant')`.
