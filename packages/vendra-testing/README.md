# Vendra Testing

Shared Pest utilities for Vendra package test suites.

## Features

- `toHaveAtLeastTwoLocales()` expectation
- `toHaveTranslationsInSync()` expectation
- `toHaveSortedTranslationKeys()` expectation
- `toSortByEverySortableColumn()` Livewire table expectation
- Deterministic translation file and key parity checks
- Provider-neutral tenant helpers that no-op when tenancy is disabled
- User factory helpers resolved from the configured authentication provider
- Tenant-feature and Filament admin test-context helpers

## Requirements

PHP 8.4+ and Laravel 13 with Pest 5 for the documented expectations.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require --dev misaf/vendra-testing
```

## Usage

Composer loads the custom expectations automatically. Use a package language directory as the expectation value:

```php
expect(__DIR__ . '/../../resources/lang')
    ->toHaveTranslationsInSync('vendra-example')
    ->toHaveSortedTranslationKeys('vendra-example');
```

Tenant-aware package tests should use `makeCurrentTestTenant()`,
`switchToTestTenant()`, and the related helpers instead of importing the
concrete Vendra Tenant provider.

Use `makeCurrentTestTenantWithFeatures()` when a test needs deterministic
Pennant state, and `setUpFilamentAdminTestContext()` to boot a package's
resources in the shared admin-panel test context.

To exercise every sortable table column in both directions:

```php
expect($listPage)->toSortByEverySortableColumn($recordsInAscendingOrder);
```

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-testing`.

## License

MIT. See [LICENSE](LICENSE).
