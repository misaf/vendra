## Vendra Phone

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep phone ownership in `misaf/vendra-phone`; never add phone tables or imports to `vendra-user-profile`.
- Register `phoneNumbers` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `PhoneNumberPolicy`, `PhoneNumberPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Use `ysfkaya/filament-phone-input` with ISO country state and canonical E.164 number storage. Do not implement a competing free-text phone input.
- Preserve international flexibility through open phone type strings and metadata.
- Each user profile has exactly one primary phone number (`is_primary`), kept by the synchronous `Observers\PhoneNumberObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `primary_profile_guard` unique index backs it in the database.
