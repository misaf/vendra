---
name: vendra-store-development
description: "Create, modify, review, or test the Vendra Store module in packages/vendra-store, changing the store domain and the storefront deployment lifecycle. Use for StorefrontProvisioner, ContainerStorefrontProvisioner, StorefrontDeployment, StorefrontDeploymentStatus, StorefrontDesiredState, StorefrontRuntimeState, StorefrontReconciliationOutcome, CreateStoreAction, ProvisionStoreAction, DeleteStoreAction, DeployStoreStorefrontAction, StartStoreStorefrontAction, StopStoreStorefrontAction, RestartStoreStorefrontAction, ReconcileStoreStorefrontAction, RequestStorefrontDeploymentAction, ProvisionStorefrontJob, DestroyStorefrontJob, ReconcileStorefrontJob, CompleteStoreProvisioningJob, CompleteStoreProvisioningAction, FailStoreProvisioningAction, StorefrontSettings, StorefrontConfigurationMap, StorefrontConfigurationValidator, StorefrontContainerDefinitionFactory, StorefrontOrigins, StoreQuota, CreateStorePage, and the storefront console commands."
---

# Vendra Store

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-store` from the project root.

## Store development

- Use the package guideline to identify the relevant Store lifecycle action or storefront port before adding an entry point.
- Put shared Filament schemas, page bases, actions and concerns here. Keep panel-specific resources in the console or reseller package.
- Build container definitions through `Support\StorefrontContainerDefinitionFactory` after `Support\StorefrontConfigurationValidator` accepts the configuration. Exercise drift and idempotence through the provisioner in tests.

## Storefront analytics

- Record validated analytics batches through `RecordStorefrontAnalyticsAction`. Keep analytics writes scoped to the current store and separate from checkout and customer records.

## Testing

- Use the shared `fakeDockerEngine()` transport helper, which registers a test driver through `ContainerManager`; domain tests must not require Docker or Podman.
- Cover each lifecycle transition, including the illegal ones the enum rejects, and the retry path that must not mark a deployment `Failed` early.
- Cover the tenancy side too: Store acting as the current tenant, host resolution, `store_id` scoping of store domains, and the billing port defaulting to `Support\NullStoreResellerResolver`.
- Keep the architecture rules in `tests/ArchTest.php` asserting this package does not use `Misaf\VendraReseller` or `Misaf\VendraConsole`, and that actions, jobs and models stay behind the provisioning port.

## Filament

- Test billing without the reseller package. Use `Tests\Fixtures\BillingSubscriber` (which supports `withPlan()`) and bind `Tests\Fixtures\BillingSubscriberResolver` when looking up a reseller by key.
