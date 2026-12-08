# Vendra platform

Vendra is a multi-tenant commerce platform. The Laravel host in `app/`
assembles the application and its panels. First-party Composer packages under
`packages/vendra-*` own reusable domains and integrations. The host installs
them as path repositories so local package changes run in the full application.

## Package boundaries

- `vendra-support` owns provider-neutral contracts and shared infrastructure.
  Reusable domain and API packages consume tenancy through those contracts.
- `vendra-tenant` implements the generic tenancy engine on Spatie multitenancy.
  The host configures the Store from `vendra-store` as the tenant.
- `vendra-store` owns stores, their domains, and the storefront lifecycle.
  `vendra-reseller` builds on Store and `vendra-console` builds on both. Billing
  relationships towards higher layers enter through contracts.
- `vendra-<domain>-api` exposes its domain through API Platform. Domain behavior
  stays in the corresponding domain package. Public resource paths follow
  `/api/{admin-navigation-group}/{model-resource}`, such as
  `/api/catalog/products`. OpenAPI is available at `/api/docs`.
- `vendra-testing` provides shared fixtures and helpers for package tests.

## Application surfaces

| Panel | Discovery root | Scope |
| --- | --- | --- |
| Admin | `app/Filament/Admin/` and registered package resources | The current store, resolved from the request domain |
| Console | `packages/vendra-console/src/Filament/` | Platform administration at `console.<central host>` |
| Reseller | `packages/vendra-reseller/src/Filament/` | Stores managed by the authenticated reseller at `reseller.<central host>` |

The console and reseller panels run outside tenant middleware. The admin
panel uses tenant-aware configuration, cache and routes. Queue work inherits
tenant context by default.

## Storefront deployments

The application records storefront intent and queues the Store package to
converge the running container. The storefront worker owns runtime access.
Traefik discovers containers and serves their domains. The estate is defined
in [`docker/stacks/`](../docker/stacks/README.md).

Read the [Store package guidelines](../packages/vendra-store/resources/boost/guidelines/core.blade.php)
for provisioning, runtime and deployment invariants.

Use the [rule index](rules/index.md) for shared conventions and
[CONTRIBUTING.md](../CONTRIBUTING.md) for setup, checks and Boost maintenance.
