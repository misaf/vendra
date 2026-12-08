---
paths:
  - 'app/Models/**'
  - 'packages/*/src/Models/**'
  - 'packages/*/src/Observers/**'
  - '**/database/migrations/**'
---

# Models and migrations

Use model configuration attributes such as `#[Fillable]`, `#[Hidden]`, `#[ObservedBy]` and `#[UseFactory]`. Document columns and casts with `@property`.

Use `Misaf\VendraSupport\Tenancy\BelongsToTenant` for domain rows scoped to a tenant. It stamps, casts, hides and scopes the configured foreign key. See the Store package guidelines for records that describe a Store directly. Register each table created with `TenantSchema::addTenantColumn()` in `TenantTableRegistry`, preserving custom table names and connections for tenancy retrofits.

Use `booted()` for defaults on the model being saved. Put guards, cascades and writes to other records in attribute-registered observers. Model methods called by observers must be public. Document whether each observer runs synchronously or on the queue.

- Run pre-write hooks, deletion guards and hooks reading `wasChanged()` or `isForceDeleting()` synchronously.
- Use queued observers with `$afterCommit = true` for cleanup that can run after commit. Split observers when they need different timing.

## Translatable Persistence

- Making a persisted model field translatable is an explicit domain choice unless this package already requires it.
- Every field listed in a model's `$translatable` array must use a JSON database column. Keep its model traits/casts, factories, validation, Filament locale UI, API serialization, and tests translation-aware.
- A field not listed in `$translatable` must use the appropriate scalar database type and must not use Spatie Translatable, translatable slug traits, locale switchers, translated callbacks, or translation-shaped array data.

## is_default vs is_primary designation flags
Name a "one of many" designation flag with the `is_` prefix, never bare `default`/`primary`: both are reserved words in MySQL, and bare names would clash with `primary()`/`default()` scopes. Plain state booleans stay bare (`active`, `in_stock`).
- `is_default`: the fallback the system picks when nothing is chosen (currency, language, transaction gateway, plan, wishlist, user profile, address). Use the IsDefault* support components; enforce a tenant-wide default among `active` rows with MaintainsSingleActiveDefault and a per-owner one (address, user profile) with MaintainsSingleFlagPerOwner.
- `is_primary`: the canonical one among an owner's own identifiers, where the others remain valid and in use (store domain, phone number). Use the IsPrimary* support components and MaintainsSingleFlagPerOwner.
Enforce one per owner in both cases.
