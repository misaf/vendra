## Vendra FAQ API

The `misaf/vendra-faq-api` package exposes `misaf/vendra-faq` domain models through API Platform for Laravel.

- Keep API code inside `packages/vendra-faq-api` using the `Misaf\VendraFaqApi` namespace.
- Use this package for API Platform resources (`ApiResource` DTOs), state providers, query parameters, service providers, and API tests.
- Import domain models from `Misaf\VendraFaq`; do not duplicate persistence or domain behavior in the API module.
- Keep Filament/admin UI in `misaf/vendra-faq`.
- Respect domain model tenancy. Tenant awareness is owned by `misaf/vendra-support` and derives from the bound `TenantResolver` (installing `misaf/vendra-tenant` enables it); there is no `tenant_aware` config toggle.
- Keep production API code tenant-provider agnostic: inherit tenancy through the `Misaf\VendraFaq` models and never reference `Misaf\VendraTenant` in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; architecture expectations remain scoped to the production `Misaf\VendraFaqApi` namespace.
- Expose `FaqResource` and `FaqCategoryResource` resources, and reference FAQ multimedia relations with `Misaf\VendraApi\ApiResource\ResourceReference`.
- Declare query parameters on the resource operations and apply them in the state provider.
- Add or update Pest tests for each resource operation, query parameters, and pagination.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraFaqApi')->not->toUse('Misaf\VendraTenant')`.
