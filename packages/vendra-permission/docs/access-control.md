# Access control

## Configuration

To use the package's role and permission models throughout the app, set
these entries in `config/permission.php`.

```php
'models' => [
    'permission' => Misaf\VendraPermission\Models\Permission::class,
    'role' => Misaf\VendraPermission\Models\Role::class,
],
```

For tenant-aware installs, enable teams and set `column_names.team_foreign_key`
to the configured tenant foreign key before migrating. Use the same key as
the shared tenant resolver.

The admin bypass role is configurable in `config/vendra-permission.php`:

```php
'admin_role' => env('VENDRA_PERMISSION_ADMIN_ROLE', RoleEnum::Admin->value),
```

The config key is `admin_role` (short and local to this file).
The env var is `VENDRA_PERMISSION_ADMIN_ROLE` (prefixed to avoid global collisions).
It defaults to `RoleEnum::Admin` — the top-level role granted to a tenant administrator; admins may create additional scoped roles themselves.
This value is used for both the `Gate::after()` admin bypass and excluding that role from the roles table query.

Pennant feature behavior is configured in `config/vendra-permission.php`:

```php
'features' => [
    'enabled' => env('VENDRA_PERMISSION_FEATURES_ENABLED', false),
    'defaults' => [
        'vendra-permission.module-enabled' => false,
        'vendra-permission.role-management' => false,
        'vendra-permission.permission-management' => false,
        'vendra-permission.bulk-role-assignment' => false,
    ],
],
```

## Filament

Resources are registered on the `admin` panel through `PermissionPlugin`:

- Roles
- Permissions

Both resources live in the shared `Customers` cluster.

Changing a role's guard goes through `ChangeRoleGuardAction`: each attached
permission is swapped for the permission of the same name under the new guard,
and dropped when that guard has none. Permissions are shared between roles, so
their own guard is never changed.

Access is feature-gated against the current scope returned by the shared
`TenantResolver`:

- `vendra-permission.module-enabled` controls both resources
- `vendra-permission.role-management` controls role resource access
- `vendra-permission.permission-management` controls permission resource access
- `vendra-permission.bulk-role-assignment` controls attach/detach role bulk actions

## Pennant Features

Feature resolution must be enabled. Tenant-aware applications reject
non-tenant scopes; unresolved feature values use `features.defaults`.

Feature map:

| Enum case | Feature key | Short key | Effect |
| --- | --- | --- | --- |
| `ModuleEnabled` | `vendra-permission.module-enabled` | `module-enabled` | Enables or hides both permission resources |
| `RoleManagement` | `vendra-permission.role-management` | `role-management` | Enables or hides the roles resource |
| `PermissionManagement` | `vendra-permission.permission-management` | `permission-management` | Enables or hides the permissions resource |
| `BulkRoleAssignment` | `vendra-permission.bulk-role-assignment` | `bulk-role-assignment` | Enables or hides attach/detach role bulk actions |

## Artisan Commands

Toggle tenant features with:

```bash
php artisan vendra-permission:feature {activate|deactivate} {feature|all} {tenant}
```

`feature` accepts:

- enum case name, e.g. `RoleManagement`
- full key, e.g. `vendra-permission.role-management`
- short key, e.g. `role-management`
- `all`

`tenant` accepts:

- tenant `id`
- tenant `slug`

The command requires `vendra-permission.features.enabled` to be `true`.

Examples:

```bash
php artisan vendra-permission:feature activate module-enabled 1
php artisan vendra-permission:feature activate permission-management acme
php artisan vendra-permission:feature deactivate all acme
```

Seed permissions and demo data for a tenant with:

```bash
php artisan vendra-permission:seed {tenant}
```

## Usage

Use this package's tenant feature flags and console command to control access in each tenant:

- `vendra-permission.module-enabled`
- `vendra-permission.role-management`
- `vendra-permission.permission-management`
- `vendra-permission.bulk-role-assignment`

Role/permission CRUD and assignment semantics follow Spatie Permission.
See: https://spatie.be/docs/laravel-permission

Demo seeders use bundled JSON fixtures in production and when their declared factory classes are unavailable. Local monorepo development continues to use factories when they are autoloadable.
