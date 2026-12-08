---
paths:
  - 'app/Filament/**'
  - 'packages/*/src/Filament/**'
---

# Filament

## Extract Filament schemas, tables and actions from the Resource
Resources stay thin. Forms, infolists and tables live in sibling classes with a static `configure()` — `Schemas/<Model>Form.php`, `Schemas/<Model>Infolist.php`, `Tables/<Model>Table.php` — and the resource just delegates:

    public static function table(Table $table): Table { return ProductTable::configure($table); }

Custom actions go in `Actions/`, pages in `Pages/`, relation managers in `RelationManagers/`.
Never hardcode a user-facing string: every label, heading and navigation item uses `__('vendra-<package>::attributes.key')` (or `::navigation.`), with the string added to the package's `lang/` files.

## Filament actions stay resource-scoped and thin
Filament actions live under src/Filament/.../<Resource>/Actions/ as one independent class per operation with Table/Bulk/Page suffix (e.g. SuspendStoreTableAction), never plural *Actions aggregators. They own only label/visibility/schema/notification and delegate writes to a domain action in src/Actions. No DB writes, dispatches, or state transitions inline. Shared helpers go in Actions/Concerns/ within the same resource. Permission attach/detach/sync plumbing is the only exempt thin wrapper.

## Status fields use badges, booleans use icons
Status/state enum values (`status`, `*_status`, `desired_state`) render as `TextEntry`/`TextColumn` `->badge()`. Boolean values use `BooleanToggle` in forms, `BooleanIconEntry`/`BooleanIconColumn` when read-only, and `BooleanToggleColumn` for authorized inline edits — never as a text badge or a prefix badge next to the name. For `active`, `is_default` and `is_primary` use the shared vendra-support components (`IsActive*`, `IsDefault*`, `IsPrimary*`) instead of hand-building them; add missing variants there.

Place clustered package resources under `src/Filament/Clusters/Resources/` with
the matching namespace. Put unclustered package resources under
`src/Filament/Resources/`. For shared navigation and component contracts see
the `vendra-support` guidelines. Keep translation keys in sync across en, de and fa. Eager-load table and relation-manager data to avoid N+1 queries.

Scope the records in `Resource::getEloquentQuery()` so tables, record actions
and global search all use the same boundary. Return an empty query when a
required reseller cannot be resolved. Passing null to the reseller predicate
would select platform-owned stores.
