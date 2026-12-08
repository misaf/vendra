---
paths:
  - 'app/**'
  - 'packages/**'
  - 'bootstrap/providers.php'
  - 'config/**'
---

# Code ownership

Keep reusable domain behavior in its owning package under `packages/vendra-<name>/src/` with the `Misaf\Vendra<Name>` namespace. Put its actions, models, enums, policies and other types there. Use the matching directory under `app/` for host-specific operations, models and wiring. Share provider-neutral contracts through `vendra-support`.

Declare new concrete classes `final` where no extension point is required. Filament and API Platform are the normal HTTP entry points. Use a single-action controller for standalone redirects, webhooks and callbacks. The host enables strict Eloquent models, so load relations explicitly.

Create users and update passwords through the `vendra-user` actions. Pass `tenant: null` to `CreateUserAction` for tenantless identities, including console and reseller users.

Use `user` for the canonical identity, `reseller` for the billing subscriber behind `stores.reseller_id`, and `administrator` for the store's tenant-level admin. Preserve `owner` where an existing contract uses it, such as cart and wishlist morphs or Filament's `$ownerRecord`.
