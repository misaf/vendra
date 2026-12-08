---
name: vendra-product-api-development
description: "Create, modify, review, or test the Vendra Product API module in packages/vendra-product-api. Use for ApiResource DTOs, State providers, query parameters, API Platform operations, filters, pagination, catalog relationships, API tests, and package service provider wiring."
---

# Vendra Product API

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-product-api` and `composer stan`.

## Module Boundary

Treat `packages/vendra-product-api` as the API Platform layer for `misaf/vendra-product`.

- Use namespace `Misaf\VendraProductApi`.
- Keep API resource DTOs, state providers, query parameters, service providers, and API tests inside this module.
- Import domain models from `Misaf\VendraProduct`; do not duplicate domain models or persistence logic in the API module.
- Keep production API code tenant-provider agnostic: inherit tenancy from the domain models and add no API tenant toggle or `Misaf\VendraTenant` reference in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; keep the architecture rule scoped to `Misaf\VendraProductApi`.
- Keep Filament/admin UI out of this module.
- Keep dependencies explicit in `composer.json`; do not add or change package dependencies without approval.

## API Platform Shape

Expose read models as API Platform resources in `src/ApiResource`, served by the shared `Misaf\VendraApi\State\EloquentResourceProvider`, with each resource's query in a `src/State` links handler (for example `ProductLinksHandler`) and its serialization in a mapper (for example `ProductMapper`).

- Define each resource as a `final readonly` DTO annotated with `#[ApiResource]`, declaring `Get`/`GetCollection` operations with explicit `uriTemplate` paths and a `provider`.
- Keep each resource `shortName` and URI path stable and kebab-case, for example `/catalog/products`, `/catalog/product-categories`, `/catalog/product-prices`.
- Reference related resources with `Misaf\VendraApi\ApiResource\ResourceReference` instead of embedding foreign models.
- Register the `src/ApiResource` directory into `api-platform.resources` and tag each state provider as `ProviderInterface` in the module service provider.
- Keep resources read-only unless a mutation is an explicit product decision.
- Keep featured storefront products scoped to the same tenant and active categories as the public catalog. Preserve the rank and product ID order and retain the existing `inStock` field.
- Select and map the same compare-at and sale-date columns in standalone and embedded price resources. Use the Product domain's promotion window to decide when to expose them.
- Keep the stock refresh projection limited to `id`, `inStock`, and `quantity`. Share the product catalog's active-category scope and include sold-out products so clients can remove them from availability.

## Resource DTO Standards

Resource DTOs define the public API contract.

- Mark the identifier property with `#[ApiProperty(identifier: true)]` and give every property an explicit type.
- Expose translated columns as `array<string, string>` locale maps such as `title` and `description`.
- Keep raw foreign keys and internal columns off the DTO; expose only intentionally public fields.
- Do the Eloquent querying, hydration, filtering, and pagination in the state provider, not the DTO.

## Filter And Query Standards

Declare supported query parameters on the resource operation.

- Add each filter as a `QueryParameter` with an API Platform filter (`EqualsFilter`, `BooleanFilter`, ...) and Laravel `constraints`.
- Set each parameter's `property` to the model column the state provider filters on.
- Apply the declared parameters inside the state provider when building the Eloquent query.
- For translated column filters, filter on the active-locale JSON path.

## Service Provider And Routes

Keep package bootstrapping minimal and predictable.

- Use the module `ServiceProvider` to register `src/ApiResource` into `api-platform.resources` and tag the state providers; API Platform generates routes from the resource operations.
- Do not hand-register route files for resource endpoints.
- Keep routes localization-package agnostic; locale-aware providers read Laravel's current locale, which the host application may resolve by any mechanism.

## Testing And Verification

Use Pest tests to protect API contracts.

- Add tests for every new resource operation and its query parameters.
- Add tests when resource shape, `shortName`, or URI paths change.
- Add tests when query parameters, filters, or pagination change.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus an expectation that the module stays tenant-agnostic, e.g. `arch()->expect('Misaf\VendraProductApi')->not->toUse('Misaf\VendraTenant')`. The API module may depend on `Misaf\VendraProduct`, but not on any concrete tenant provider.
- Run checks from the host app: `php artisan test --compact --testsuite=vendra-product-api` and `composer stan`.
