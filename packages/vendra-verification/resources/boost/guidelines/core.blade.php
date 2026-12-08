## Vendra Verification

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep verification ownership in `misaf/vendra-verification`; never add verification provider fields to User Profile.
- Register `verifications` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `VerificationPolicy`, `VerificationPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Keep type, provider, and status workflows provider-neutral. Use ISO country and JSON metadata for jurisdiction/provider-specific data.
- Verification fields are scalar and non-translatable unless explicitly declared in `$translatable`.
- Never import Address, Phone, or Document providers; cross-provider orchestration belongs in the host application.
