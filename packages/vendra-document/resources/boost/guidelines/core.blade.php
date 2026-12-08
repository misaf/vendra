## Vendra Document

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep document metadata ownership in `misaf/vendra-document`; User Profile exposes only an extension registry.
- Depend explicitly on `misaf/vendra-multimedia` for file persistence. Documents implement `HasMedia`, use a private single-file media collection, and must not add custom disk/path columns or raw `FileUpload` storage.
- Register `documents` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `DocumentPolicy`, `DocumentPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Documents vary by jurisdiction: keep type open, store ISO issuing country and structured JSON metadata, and avoid country-specific columns in User Profile.
- Store uploaded documents through Vendra Multimedia on a private disk by default. Never assume public visibility.
- Document fields are scalar and non-translatable unless explicitly listed in `$translatable`.
