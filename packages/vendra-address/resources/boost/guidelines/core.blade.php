## Vendra Address

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep address ownership in `misaf/vendra-address`; never add address tables or provider imports to `vendra-user-profile`.
- Depend one-way on `vendra-user-profile`, register the `addresses` relation dynamically, and register the Filament relation manager through `UserProfileRelationManagers`.
- Keep `AddressPolicy`, `AddressPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Keep addresses country-adaptable: use ISO country code, locality, administrative area, sorting code, three address lines, locale, and JSON metadata for jurisdiction-specific fields.
- Address metadata is structured provider/country data, not translated content.
- Each user profile has exactly one default address (`is_default`), kept by the synchronous `Observers\AddressObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `default_profile_guard` unique index backs it in the database.
