# AGENTS.md

Read [.ai/project-context.md](.ai/project-context.md) for the application and package boundaries.
Before planning or editing, read every applicable rule in [.ai/rules/index.md](.ai/rules/index.md).

For package work, read the relevant `resources/boost/skills/*/SKILL.md` in the owning
package. When editing guidance, update the package source and regenerate `AGENTS.md`
with Boost.

See [CONTRIBUTING.md](CONTRIBUTING.md#maintain-ai-guidance) for the Laravel Boost refresh
workflow. Keep handwritten guidance outside the generated block.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== misaf/vendra-activity-log/core rules ===

## Vendra Activity Log

The `misaf/vendra-activity-log` package owns activity/audit logging and the Filament admin UI for activity log records.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep activity-log domain code inside `packages/vendra-activity-log` using the `Misaf\VendraActivityLog` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep the final Activity Log schema in this package's single create migration, including event, batch UUID, and optional tenant ownership. Do not publish Spatie's base and follow-up migrations alongside it.
- `Listeners\LogSettingsActivity` listens to `SavingSettings` and logs a settings class that implements `ShouldLogActivity`: only the properties the save changes, with the stored values read from a fresh instance as `old`, under log name `settings` and the settings group as description, with no subject. A save without a current store writes the platform row and is logged as platform activity. Keep platform (global repository) settings classes off `ShouldLogActivity` for now: saved while a store is current, `BelongsToTenant` would stamp that store on their entry.
- `activity_log.tenant_id` is nullable and a null is platform activity, so `activity_log` stays out of `TenantTableRegistry` (the `vendra-tenant:enable` retrofit would backfill it and force NOT NULL). `LogModelActivity` records the current store when there is one; without one it records the store that owns the subject (the subject's tenant id, or the key of a tenant model itself) and leaves a tenantless subject as platform activity, so logging never fails the write in the console or reseller panels. The admin panel's tenant scope hides platform activity from stores.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep the read-only Filament resource under `src/Filament/Clusters/Resources`, delegate table configuration to `Tables/ActivityLogTable.php`, and preserve its shared `SystemCluster` assignment. Do not add a form schema unless activity records intentionally become editable.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` case; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraActivityLog')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-address/core rules ===

## Vendra Address

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep address ownership in `misaf/vendra-address`; never add address tables or provider imports to `vendra-user-profile`.
- Depend one-way on `vendra-user-profile`, register the `addresses` relation dynamically, and register the Filament relation manager through `UserProfileRelationManagers`.
- Keep `AddressPolicy`, `AddressPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Keep addresses country-adaptable: use ISO country code, locality, administrative area, sorting code, three address lines, locale, and JSON metadata for jurisdiction-specific fields.
- Address metadata is structured provider/country data, not translated content.
- Each user profile has exactly one default address (`is_default`), kept by the synchronous `Observers\AddressObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `default_profile_guard` unique index backs it in the database.

=== misaf/vendra-affiliate/core rules ===

## Vendra Affiliate

The `misaf/vendra-affiliate` package owns affiliate and referral management with commission tracking and the Filament admin UI for affiliates and affiliate users.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (the default commission percent and signup bounty, which conversions earn commission, commission auto-approval, the referral cookie lifetime and redirect URL, and the payout minimum) live in `Settings\AffiliateSettings` (group `affiliate`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageAffiliateSettings` edits them in the admin System cluster; read them with `resolve(AffiliateSettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep affiliate domain code inside `packages/vendra-affiliate` using the `Misaf\VendraAffiliate` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Keep `ProcessAffiliatePayoutAction` atomic: consuming commissions, creating the payout, and creating **and approving** the Commission transaction (which settles the wallet via the transaction module's ledger) happen in one database transaction. A payout is `Completed` only after its transaction is approved; on failure everything rolls back and commissions stay `Approved` and payable. The missing-user branch records a `Failed` payout without consuming commissions.
- Change a commission's status from the admin panel only through `Actions\ApproveAffiliateCommissionAction` (Pending → Approved) and `Actions\ReverseAffiliateCommissionAction` (Pending or Approved → Reversed). Both lock the row and recheck the status, so a commission paid out in the meantime is never reversed.
- Conversions (deposit and checkout) resolve the referrer through `Models\AffiliateReferral::forUser()` and credit through `Actions\CreditCommissionAction`; do not repeat the referral lookup.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraAffiliate')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

- Affiliate, commission, and payout status columns are constrained to their domain enums.

=== misaf/vendra-affiliate-api/core rules ===

## Vendra Affiliate API

The `misaf/vendra-affiliate-api` package exposes the public referral lookup surface for `misaf/vendra-affiliate` through API Platform for Laravel.

- Keep API code inside `packages/vendra-affiliate-api` using the `Misaf\VendraAffiliateApi` namespace; keep affiliate persistence and workflows in `misaf/vendra-affiliate`.
- Treat the API as public. Referral-code lookup is read-only and exposes active affiliates only, returning just the referral code and creation timestamp; never expose users, commission terms, payouts, or other financial data. The only write is the public, throttled, validated referral-visit endpoint (`POST /marketing/affiliate-clicks`), which delegates to the `misaf/vendra-affiliate` domain action, returns `204`, and serializes no output.
- Keep the active-affiliate constraint in the State provider query so collection, filtered, and individual-resource operations enforce the same visibility rule.
- Keep the `#[ApiResource]` DTOs, State providers/processors, query-parameter and `FormRequest` validation, and operation routes synchronized when the API Platform shape changes.
- Inherit tenant isolation from the Affiliate model and keep production API code free of `Misaf\VendraTenant` and API tenant toggles. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Cover public field visibility, active/suspended behavior, filters, and resource operations with focused Pest tests.
- Keep `tests/ArchTest.php` enforcing the PHP, security, and Laravel presets plus `not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-api/core rules ===

## Vendra API

The `misaf/vendra-api` package provides shared API Platform for Laravel infrastructure — reusable `ApiResource` DTOs such as `ResourceReference` and service-provider wiring — consumed by the per-domain API modules (`misaf/vendra-*-api`).

- Keep shared API code inside `packages/vendra-api` using the `Misaf\VendraApi` namespace.
- Use this package for cross-cutting API Platform building blocks: shared `ApiResource` DTOs such as `ResourceReference` and API service-provider wiring. Domain resources, state providers, and routes belong in the per-domain API modules, not here.
- Keep every domain API localization-package agnostic: do not require `misaf/vendra-localization` or attach `vendra.locale` inside API packages. Locale-aware behavior may read Laravel's current locale, while the host application decides whether and how to resolve it.
- Depend only on framework and API Platform packages. Never import a domain module or a concrete tenant provider such as `Misaf\VendraTenant`; this module stays domain- and tenant-agnostic.

### Write-side architecture (command/query seam)

- Reads and writes are already split the CQRS-lite way: API Platform **State Providers** are the read/query side, **State Processors** are the write/command side. Keep formal CQRS infrastructure (a command/query bus, separate read models, `*Handler` classes) out — it is not needed here.
- **Mappers compose shared concerns, they do not copy each other.** A `ResourceMapper` gets its guard and its related-record references from `Misaf\VendraApi\State\Concerns\MapsResourceReferences` (`expectModel()`, `referenceTo()`, `referencesTo()`) and its media list from `Misaf\VendraMultimediaApi\State\Concerns\MapsPublicMultimedia` (`publicMultimedia()`, with `onlyWhenLoaded: true` on category mappers so a collection does not query per row). The multimedia concern lives in `vendra-multimedia-api` because that package already depends on `vendra-api`; putting it the other way round would be a cycle. Copying a sibling package's mapper is how the resources drifted apart — the custom-page resource lost its timestamps that way.
- **A `LinksHandler` selects only the columns its mapper reads.** A category rendered as a `ResourceReference` needs `id,name`; selecting the whole row costs on every page of a collection.
- **Processors are thin adapters.** A `ProcessorInterface` implementation maps the resource DTO to domain inputs and calls exactly one domain **Action**'s `execute()`. No persistence, `DB` transactions, or business rules live in a Processor — those belong in the Action, so the API and Filament panels invoke the same command path. See `Misaf\VendraAffiliateApi\State\RecordReferralVisitProcessor` delegating to `Misaf\VendraAffiliate\Actions\RecordAffiliateClickAction`, and the arch rules that enforce it in that package's `tests/ArchTest.php`.
- Domain write logic lives in single-purpose Action classes named with the `-Action` suffix and a single `execute()` method (e.g. `CreateTransactionAction`, `SubscribeAction`). Reserve the `-Action` suffix for Filament UI action factories only when they build a `Filament\Actions\Action`; those use `-TableAction`/`-PageAction` to stay distinct from domain Actions.
- **Do not add a command bus** until a concrete need appears: writes that must be queued/async, or a cross-cutting concern (logging, transactions, auth) that must wrap every command uniformly. When that day comes, use Laravel's built-in `Illuminate\Bus` + queued jobs (an Action can implement `ShouldQueue` or be wrapped by a job) — no new dependency.

- Keep shared DTOs reusable across resource types, and keep their behavior covered by focused tests.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraApi')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-attribute/core rules ===

## Vendra Attribute

The `misaf/vendra-attribute` package owns reusable tenant-aware attributes and polymorphic attribute values, including their Filament administration UI.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep attribute code inside `packages/vendra-attribute` using the `Misaf\VendraAttribute` namespace.
- Keep the module independent of product or other consumers. Consumers attach values through `HasAttributeValues`; never add consumer-specific columns or relationships to this package.
- `AttributeValue` belongs to an `Attribute` and a polymorphic `attributable`; preserve that generic relationship and the sortable `position` contract.
- Resolve attribute models through the support-layer `AttributeResolver`; keep the provider binding aligned when model contracts change.
- Derive tenancy from `misaf/vendra-support` and let `BelongsToTenant` assign `tenant_id`. Never reference `Misaf\VendraTenant` or set tenant IDs manually.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Keep unit options config-driven through `AttributeUnits`, keep Filament resources thin, and update all supported translations together.
- Keep `AttributeResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Attributes`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Keep architecture tests enforcing independence from Product, Tenant, Vendra Tagger, and Spatie Tags.
- Own the concrete `Misaf\VendraAttribute\Support\EloquentAttributeResolver` adapter here and bind it to Support's `AttributeResolver` contract. Preserve configurable attribute/value models, column names, active filtering, ordering, and fallback behavior. Consumers depend on the shared contract rather than this adapter.

- The resolver applies `TenantAwareness::constrainToCurrentTenant()` even when a configured model has no tenant scope. With tenancy enabled, use the resolver-defined tenant column: a current tenant sees its own active attributes and a tenantless caller sees only platform rows. Unexpected failures are reported through Laravel before falling back; empty catalogs and missing tables remain quiet.

=== misaf/vendra-attribute-api/core rules ===

## Vendra Attribute API

The `misaf/vendra-attribute-api` package exposes active attributes and their values from `misaf/vendra-attribute` through API Platform for Laravel.

- Keep API code inside `packages/vendra-attribute-api` using the `Misaf\VendraAttributeApi` namespace; keep models and persistence in `misaf/vendra-attribute`.
- Expose both the `AttributeResource` (`Attribute`) and `AttributeValueResource` (`AttributeValue`) `ApiResource` DTOs. Keep the operations read-only and synchronize the DTOs, state providers, query parameters, and tests when either contract changes.
- Preserve the attribute shape (`name`, `description`, `unit`, `position`, `active`) and the attribute-value shape (`attribute_id`, `value`, read-only `position`). List/show only active attributes and values belonging to active attributes; do not expose polymorphic type/ID internals.
- Bind `AttributeApiResolver` to this package's provider-neutral resolver so product APIs can obtain the attribute-value resource without importing this package. Product categories expose `attributeValues`; products expose `attributeValues` and `selectedAttributeValues`.
- Keep endpoints read-only and non-authorizable; do not add mutations without an authorization design and tests.
- Keep both resource families' DTOs, state providers, query parameters, service-provider registration, filters, and tests synchronized.
- Inherit tenant isolation from `AttributeValue` and keep production API code free of `Misaf\VendraTenant` and API tenant toggles. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep `tests/ArchTest.php` enforcing the PHP, security, and Laravel presets plus `not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-blog/core rules ===

## Vendra Blog

The `misaf/vendra-blog` package owns blog domain behavior and the Filament admin UI for posts and post categories.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep blog domain code inside `packages/vendra-blog` using the `Misaf\VendraBlog` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep API Platform serialization and API routes in `misaf/vendra-blog-api`.
- Follow existing model conventions: tenant ownership, translated `name` / `description` / `slug`, soft deletes, sortable `position`, media collections, factories, and typed relationships.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The blog module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraBlog')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

=== misaf/vendra-blog-api/core rules ===

## Vendra Blog API

The `misaf/vendra-blog-api` package exposes `misaf/vendra-blog` domain models through API Platform for Laravel.

- Keep API code inside `packages/vendra-blog-api` using the `Misaf\VendraBlogApi` namespace.
- Use this package for API Platform resources (`ApiResource` DTOs), state providers, query parameters, service providers, and API tests.
- Import domain models from `Misaf\VendraBlog`; do not duplicate persistence or domain behavior in the API module.
- Keep Filament/admin UI in `misaf/vendra-blog`.
- Respect domain model tenancy. Tenant awareness is owned by `misaf/vendra-support` and derives from the bound `TenantResolver` (installing `misaf/vendra-tenant` enables it); there is no `tenant_aware` config toggle.
- Keep production API code tenant-provider agnostic: inherit tenancy through the `Misaf\VendraBlog` models and never reference `Misaf\VendraTenant` in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; architecture expectations remain scoped to the production `Misaf\VendraBlogApi` namespace.
- Declare query parameters on the resource operations and apply them in the state provider.
- Add or update Pest tests for each resource operation, query parameters, and pagination.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraBlogApi')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-cart/core rules ===

## Vendra Cart

The `misaf/vendra-cart` package owns temporary shopping selections before checkout and the Filament administration UI for inspecting carts and their items.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (how many days a new cart lives, or null for no expiry) live in `Settings\CartSettings` (group `cart`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageCartSettings` edits them in the admin System cluster; read them with `resolve(CartSettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep cart domain code inside `packages/vendra-cart` using the `Misaf\VendraCart` namespace.
- `Cart` owns lifecycle data such as its token, optional polymorphic owner, expiration, and items. `CartItem` stores quantity and optional selection metadata.
- Reference products, variants, and other purchasable records only through the `sellable` polymorphic relationship. Never copy catalog ownership, pricing, stock, names, or product-specific classes into this module.
- Keep the package independent of product models, catalog implementations, and concrete tenant providers. Register `CartResource` through `CartPlugin`; sellables from any module resolve through the polymorphic relationship.
- Derive tenant awareness through `misaf/vendra-support`. Apply `BelongsToTenant` to `Cart`; items inherit tenant isolation through their parent cart. Never assign `tenant_id` directly or add a `tenant_aware` config toggle.
- Preserve the unique cart-item identity of `cart_id`, `sellable_type`, and `sellable_id`. Adding the same sellable should change quantity rather than create duplicate rows.
- Treat carts as temporary state. Keep expiration explicit and avoid turning carts into orders, payments, stock reservations, or immutable pricing snapshots; those concerns belong to checkout/order modules.
- Keep `CartResource` in the shared `SalesCluster` under `src/Filament/Clusters/Resources`, with forms in `Schemas`, tables in `Tables`, and items managed through the cart relation manager. The administration UI may inspect and delete carts/items but must not edit external sellables.
- Keep `CartResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Carts`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Display resolved owner records through a human-readable label (`username`, `name`, or `email`) and eager-load the polymorphic owner instead of exposing raw morph type and ID columns.
- Use `CartPolicyEnum` and `CartItemPolicyEnum` as permission sources, keep policies aligned with exposed Filament actions, and update `PermissionPolicySeeder` when abilities change.
- Update English, German, and Persian translation files together and keep their keys in parity.
- Keep `DemoContentSeeder` standalone by resolving existing owners through Laravel's configured authentication model. Fall back to guest carts only when no owners exist, and never fabricate unresolved sellable references.
- Add focused Pest coverage for relationships, migration constraints, policies, Filament registration, configuration, and meaningful user-visible behavior.
- Keep architecture tests enforcing that `Misaf\VendraCart` does not use `Misaf\VendraTenant` or `Misaf\VendraProduct`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

- Adding an item locks the cart before its items, sharing the lock order used by checkout so additions cannot race with cart conversion.

- Counter handoffs store only the tenant selection, currency, expiry, and a token hash. The host revalidates the catalog and consumes the handoff in the same transaction that creates the customer cart.

=== misaf/vendra-cart-api/core rules ===

## Vendra Cart API

The `misaf/vendra-cart-api` package owns API Platform resources (`ApiResource` DTOs), state providers, query parameters, and service-provider wiring for `misaf/vendra-cart`.

- Keep cart API code inside `packages/vendra-cart-api` using the `Misaf\VendraCartApi` namespace.
- Keep cart models, migrations, factories, policies, seeders, and Filament UI in `misaf/vendra-cart`; this package only serializes and routes them.
- Expose the `CartResource` and `CartLine` resources under `/sales/carts`, served by the shared `EloquentResourceProvider` through `CartLinksHandler` and `CartMapper`.
- Keep the operations read-only and authenticated: attach `middleware: 'auth:sanctum'` and a `policy` enforced by `ShoppingCartPolicy`. Never expose unauthenticated cart mutation.
- Keep the cart owner morph columns private (`ownerType`, `ownerId`); do not serialize raw `owner_type` or `owner_id`.
- Serialize each line's `sellableType`, `sellableId`, quantity, and metadata via `CartLine`.
- Do the Eloquent querying, hydration, and pagination in the state provider, not the DTO.
- Rely on the cart models' support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep Pest architecture tests and focused resource/state-provider/policy tests current.

=== misaf/vendra-console/core rules ===

## Vendra Console

The `misaf/vendra-console` package is the **console (platform admin) panel**. It is the console user's cross-tenant view of resellers, plans, and stores, and it is presentation only — every state change it performs belongs to a domain package's action.

- Keep console panel code inside `packages/vendra-console` using the `Misaf\VendraConsole` namespace.
- The console Languages and Language Lines resources reuse `vendra-language`'s forms, tables, and actions while scoping records to tenantless platform rows. The console resources authorize shared actions; store translations remain separate.
- `PlanForm` edits a plan's features from `Misaf\VendraSupport\Enums\PlanFeature` and one field per `PlanLimit` under `limits`; the pages pass the data through `PlanForm::normalizeLimits()`, which drops empty (unlimited) limits and stores no map when none is set. Lowering a plan is allowed, but `EditPlan` warns after a save that leaves resellers on the plan over it (`Misaf\VendraReseller\Support\ResellersOverPlan`), and the reseller table's `over_plan` filter lists every reseller whose stores no longer fit its active plan.
- `ChangePlanTableAction` disables and labels plans a reseller's stores have outgrown (`PlanCoverage::covers()`); the current plan stays selectable to drop a scheduled change. `RenewSubscriptionTableAction` charges and describes the plan `PlanCoverage::renewalPlan()` returns and notes an outgrown scheduled downgrade. The reseller table and view show `PlanFeature::PrioritySupport` from the active plan (`has_priority_support`, a `withExists` on the resource query) and filter by it. The table reuses `vendra-user`'s `UsernameColumn`, `EmailColumn` and `EmailVerifiedAtColumn` and their query-builder constraints, named with the `user.` relationship prefix.
- **This is the topmost layer.** The dependency arrow points one way — `vendra-console` → `vendra-reseller` → `vendra-store` → `laravel-docker-engine` — so nothing may depend on this package. A behaviour other panels also need belongs in the domain package, not here.
- **The console panel runs outside the tenant middleware stack** so a console user can work across every tenant. Never assume a current tenant. Scope platform-owned currency and language records to tenantless rows; keep cross-tenant operational listings unscoped where intended.
- The panel has its own `console` auth guard but shares the canonical `User` (`misaf/vendra-user`) with every other panel: the `console` guard uses the `console` provider (`tenantless-eloquent` driver, `tenant_id IS NULL` on every lookup) and the `console` password broker, whose reset tokens live in `console_password_reset_tokens` rather than the tenant-facing `password_reset_tokens` or the reseller panel's `reseller_password_reset_tokens`, so neither a tenant row sharing an email nor the reseller panel can win a login or consume a console reset token. Console authorization is the `consoles` table, modelled by `Models\Console` — one row per user (`consoles.user_id` is unique), never an identity or something to authenticate against; an active row grants panel access, an inactive or missing row denies it — enforced by `Auth\ConsolePanelAccessResolver` registered from `Providers\ConsoleServiceProvider` into `vendra-user`'s `PanelAccessRegistry`; a console user holds no tenant or reseller relationship. It is served by `Providers\ConsolePanelServiceProvider` on the `console.` subdomain of `vendra-tenant.central_host`, the host in `APP_URL`; there is no console domain config key or env override, and no `ConsoleAddress` support class. Because the central host is resolved when config loads, changing `app.url` at runtime does not move the panel. There is no console URL config key: the absolute link printed with issued credentials comes from the panel itself, `Filament::getPanel('console')->getLoginUrl()` in `Support\ConsoleCredentials`, so it cannot drift from the registered domain — never reassemble that link from a scheme and a host. The console user's address is config too: callers read `Config::string('vendra-console.default_email')`, so a deployment sets `VENDRA_CONSOLE_DEFAULT_EMAIL` rather than relying on the app host. It must stay a valid address, because it is validated with `UserRules::email()` like every other address in the app and a dotless domain such as `console@localhost` is rejected. Never hand-write the row: new console users go through `Actions\CreateConsoleUserAction`, access for an existing user through `Actions\GrantConsoleAccessAction`, passwords through `vendra-user`'s `UpdateUserPasswordAction`, and revocation through `Actions\RevokeConsoleUserAction`, which locks every active console, deactivates the user's row (granting again reactivates it) and throws `Exceptions\LastConsoleUserException` rather than deactivate the last active console user. Each action has one command: `vendra-console:user-create`, `vendra-console:user-grant`, `vendra-console:user-password`, `vendra-console:user-revoke`. There are no mode flags, and no command falls through into another job — a command whose user is in the wrong state fails and names the sibling to run. `Database\Seeders\ConsoleSeeder` calls `Actions\CreateConsoleUserAction` directly (never a command, so it runs without Artisan or prompts) for `Config::string('vendra-console.default_email')` on a fresh install, only while no active console exists (generated password, printed once — there is no credentials config).
- Resources are thin. `StoreResource`, `ResellerResource`, and `PlanResource` render and delegate: store creation goes through `Misaf\VendraStore`'s `CreateStorePage` and `StorefrontConfigurationFields`, aliases are managed in `DomainsRelationManager`, a subclass of that package's, whose header adds one (`AddDomainAliasTableAction`) and whose rows soft-delete one (`RemoveDomainAliasTableAction`, never the primary), and reseller offboarding through `OffboardResellerTableAction`, which delegates to `Misaf\VendraReseller`'s `OffboardResellerAction`. Do not write a state change directly in a page or table action.
- `StorefrontDeploymentResource` is the console's read-only operational history. Runtime reads go through `StorefrontRuntimeSnapshots`; retry, reconcile, and restart go through `vendra-store` actions. Never call Docker, Podman, or the controller API from Filament.
- `ContainerRuntimeHealth` reads the runtime health report the storefront worker records (`vendra-store`'s `RecordStorefrontRuntimeHealthJob`, scheduled every minute). Deployment observation and store/deployment log modals read `StorefrontRuntimeSnapshots`, which queues collection on the same worker and expires results after 30 seconds. Poll pending/results without calling the runtime from a panel request; the web container holds no runtime socket.
- `NeedsAttention` and `PlatformMetrics` stats link to existing resource filters. Keep the count and the linked filter semantically identical so a console user lands on the records represented by the stat.
- Store lifecycle, storefront lifecycle, safe offboarding/restoration, administrator membership, reseller-user credentials/replacement, and subscription lifecycle controls must invoke the corresponding `vendra-store`, `vendra-user`, `vendra-reseller`, or `vendra-subscription` actions. Do not reintroduce active/domain toggle columns or raw delete/force-delete actions for domain transitions.
- The console store form resolves the optional billing reseller and exposes `create_storefront`, defaulting on. When explicitly off, `CreateStorePage` still creates the store and domain but skips `RequestStorefrontDeploymentAction`; the reseller panel keeps storefront creation mandatory. Creation collects only managed image and slug, deploys with sample storefront details, and leaves later edits to the tenant's admin Storefront settings page.
- Reassigning a store's billing reseller goes through `Misaf\VendraStore`'s `AssignStoreResellerAction`, driven by `Filament\Resources\Stores\Actions\AssignResellerTableAction`. Never expose `reseller_id` as a plain form field: reassignment consumes a slot in the receiving reseller's plan, and a select would write the column straight past `StoreQuota`.
- `Filament\Resources\ActivityLogs\ActivityLogResource` is the console's own read-only audit view, deliberately not the clustered, permission-gated resource `misaf/vendra-activity-log` ships to the admin panel. A console user holds no tenant roles, so this resource states its own rule (`canViewAny()` true, every write false). Rows arrive unscoped because `TenantScope` only applies while a tenant is current and this panel has none — that is the feature, not a leak. Platform activity (null tenant id) shows the `vendra-console::attributes.platform` placeholder in the Store column.
- `Filament\Resources\Invoices\InvoiceResource` is read-only over the subscription engine's `SubscriptionInvoice`; downloads render through `SubscriptionInvoicePdf`, and wallet checks before a charge add tax through `TaxedAmount`.
- The console has no config file. Everything a console user edits at runtime is a settings row: `Filament\Pages\ManagePlatformSettings` edits `Misaf\VendraConsole\Settings\ConsoleSettings` (the panel brand name, read per request) and `Misaf\VendraConsole\Settings\BillingSettings` (seller details and the tax rate in basis points, served to the subscription engine as its `BillingProfile` by `Support\SettingsBillingProfile`) alongside `Misaf\VendraStore\Settings\StoreCreationSettings`, and `StoreResource::canCreate()` reads its `open` flag. A rule the reseller or store layer must honour belongs to the layer that enforces it, never to console config.
- `ConsoleServiceProvider` registers `ConsoleSettings`, `BillingSettings` and this package's `database/settings` migrations with `RegistersSettings`; the host's `config/settings.php` lists no package class.
- Console password forms use `Filament\Forms\Components\NewPasswordInput` and `PasswordConfirmationInput`; add `visibleOn()` or a `GeneratePasswordAction` hint at the call site instead of rebuilding the password `TextInput` chains.
- Two-factor authentication is required on the console: the panel registers Filament's `AppAuthentication` provider with recovery codes and `isRequired: true`, so a console user without an authenticator app is sent to set one up before any page, and manages it from the profile page. A console user who lost both the app and the recovery codes is reset with `vendra-console:user-two-factor-reset` (same identifier handling as `user-revoke`, `--force` to skip the confirmation), never from the panel, so one console account cannot strip another's second factor. A reseller's user is reset from the reseller row's `ResetUserTwoFactorTableAction`. Both go through `vendra-user`'s `ResetUserAppAuthenticationAction`. Console tests that make HTTP requests act as a user from `User::factory()->withAppAuthentication()`, or the request redirects to the setup page.
- The console-user commands own their own input handling. `Console\Commands\Concerns\IdentifiesConsoleUser` normalizes `--email` and `--username` and searches for a user an interactive run leaves unnamed; when an interactive `user-grant`, `user-revoke` or `user-password` run names neither identifier, `IdentifiesConsoleUser::searchForMissingUser()` searches tenantless users by email or username with Laravel Prompts' `search()` (users without an active console for `user-grant`, with one for the other two) and writes the chosen email back into `--email`, so it is validated like the option, and fails instead of searching when no user fits; each command validates that every supplied identifier exists with `UserRules::exists()`, whose message names it, then fetches the user with `User::query()->tenantless()->identifiedBy($email, $username)->first()`, which returns null when the email and the username name different users; every command owns its own validation order, messages, and returns before any write. `vendra-console:user-create` requires an explicit `--username`, passed to `CreateConsoleUserAction::execute($username, $email, $password)`; an interactive run that omits `--email` or `--username` is asked for it with Laravel Prompts' `text()`, which checks the normalized answer against `UserRules` and asks again until it passes, then writes it back into the input so it is normalized like the option; a run without interaction fails. Validate its format with `UserRules::username()`; conflicts fail without suffixes or retries, and `ConsoleSeeder` explicitly uses `console`. Its `--email` is required and never defaults to the config address, and an address or username already held by a tenantless user fails `UserRules::unique()` validation rather than resetting or granting, and the message names both `vendra-console:user-grant` and `vendra-console:user-password`; the prompts check the same rules and ask again. `vendra-console:user-password` falls back to the config address only when a run without interaction names neither identifier, requires an active console (otherwise it points at `vendra-console:user-grant`), checks it again under a lock on the active console row inside the transaction that writes the password, and never creates. A pointer to a sibling command is part of the single error message, never a separate `$this->line()`. `vendra-console:user-grant` sets `--password` only alongside a new grant; for a user who already has access it fails and points at `vendra-console:user-password`. Without interaction, `vendra-console:user-grant` and `vendra-console:user-revoke` require an identifier, expressed with native rules rather than hand-written guards: `required_without` on each identifier demands at least one, then `exclude_if:<field>,null` drops an omitted option (it must follow `required_without`, since exclusion stops the field's remaining rules) and `filled` rejects a supplied but blank one, so a blank option is rejected instead of standing in for the other. `vendra-console:user-password` uses the same `filled` pattern; command messages are hardcoded English, with no translation keys. `vendra-console:user-password` prompts to confirm a generated password; without interaction it fails and points at `--force` or `--password`. Every prompt uses Laravel Prompts (`text()`, `password()`, `confirm()`), never `$this->ask()`, `$this->secret()` or `$this->confirm()`. The commands that take `--password` ask for it without echo with `password()` (`Console\Commands\Concerns\ReadsGivenPassword`) when the option is given no value, asking again until the answer passes `UserRules::password()`; apart from those, `user-create`'s identifier questions and the user search, the commands never prompt. Supplied and generated passwords must pass `required` and `UserRules::password()`; explicitly empty or whitespace-only passwords fail, and generated ones come from `PasswordGenerator::generate()`, which reads the same policy. Existing-user operations preserve the username.
- Identifiers resolve separately: a username-only run never falls back to the configured address, and both identifiers together must name the same tenantless user: one that names nobody fails with that identifier, and two naming different users are rejected as mismatched. No command creates or grants on behalf of another — an unmatched user fails with a pointer at the command that does that job.

### Access and reseller management

- Use `Models\Console` for access queries and `Console::factory()->for($user)->create()` in tests. Each user has one access row. Grant and revoke via `GrantConsoleAccessAction` and `RevokeConsoleUserAction`; the revoke action locks active access rows and rejects removing the last console user. Use `CreateConsoleUserAction` for a new identity and the User package's `UpdateUserPasswordAction` for password changes.
- Reseller rows and global search land on `ViewReseller`. The form is create-only. Keep user accounts, subscriptions, renewals and offboarding in row action groups with modal confirmations or slide-overs.

=== misaf/vendra-currency/core rules ===

## Vendra Currency

The `misaf/vendra-currency` package owns currency management: a fiat/crypto catalog backed by `moneyphp` (`Support\CurrencyRegistry`), install-on-demand `Currency` rows with a single enforced default (`default_guard` unique index + `CurrencyObserver` + `SetDefaultCurrencyAction`), money formatting via `cknow/laravel-money`, and the Filament admin UI for currencies. Exchange-rate storage is intentionally out of scope for now.

- Keep `currencies` out of `TenantTableRegistry`: its null tenant id is a platform currency, and `vendra-tenant:enable {tenant}` would backfill those rows and force the column NOT NULL. Register any new tenant-only table (a non-nullable `TenantSchema::addTenantColumn()`) there, preserving configured table names and connections.

- Keep currency domain code inside `packages/vendra-currency` using the `Misaf\VendraCurrency` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Tenantless `currencies` rows are the platform's currencies (the console's, for plans and reseller wallets); each tenant keeps its own set and default. Outside a tenant, the install and default actions, `CurrencyForm` and the bound `CurrencyResolver` work on the platform rows through `TenantAwareness::constrainToCurrentTenant()`, and `Currency::query()->platform()` reaches them from inside a tenant too. Keep the `platform_code_guard` and `platform_default_guard` unique columns in the migration. Pass the authorizing resource to `CurrencyTable::configure()`, `InstallCurrenciesTableAction::make()` and `SetDefaultCurrencyTableAction::make()` rather than checking the policy directly.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraCurrency')->not->toUse('Misaf\VendraTenant')`.
- Own the concrete `Misaf\VendraCurrency\Support\EloquentCurrencyResolver` adapter here and bind it to Support's `CurrencyResolver` contract. Preserve configurable models and columns, active filtering, default selection, tenant isolation, and fallback behavior. Consumers depend on the shared contract rather than this adapter.

- Unexpected resolver and query failures are reported through Laravel before returning currency defaults. Missing providers, empty catalogs, and tables awaiting migration remain quiet fallbacks.

=== misaf/vendra-custom-page/core rules ===

## Vendra Custom Page

The `misaf/vendra-custom-page` package owns CMS custom pages and page categories and the Filament admin UI for custom pages and page categories.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep custom-page domain code inside `packages/vendra-custom-page` using the `Misaf\VendraCustomPage` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep API Platform schemas, resources, queries, routes, and server wiring in `misaf/vendra-custom-page-api`; do not add API transport code to this domain package.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraCustomPage')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

=== misaf/vendra-custom-page-api/core rules ===

## Vendra Custom Page API

The `misaf/vendra-custom-page-api` package exposes `misaf/vendra-custom-page` domain models through API Platform for Laravel.

- Keep API code inside `packages/vendra-custom-page-api` using the `Misaf\VendraCustomPageApi` namespace.
- Import `CustomPage` and `CustomPageCategory` from `Misaf\VendraCustomPage`; do not duplicate persistence or domain behavior.
- Keep the API read-only and tenant-provider agnostic. Tenant scoping comes from the domain models through Vendra Support.
- Keep the API localization-package agnostic. Use Laravel's `api` middleware only; locale-aware filters read Laravel's current locale without requiring a resolver package.
- Expose translated `name`, `description`, and `slug` fields as `array<string, string>` locale maps hydrated from the domain models' translations in the state provider.
- Declare query parameters as `QueryParameter`s on the resource operations, using API Platform filters (`EqualsFilter`, `BooleanFilter`, ...) with Laravel `constraints`, and apply them in the state provider.
- Reference the domain models' multimedia and category relations with `Misaf\VendraApi\ApiResource\ResourceReference` instead of embedding foreign models.
- Keep category, page, and multimedia references read-only.
- Add Pest coverage for each resource operation, query parameters, pagination, and tenant isolation.
- Keep architecture tests preventing production code from referencing `Misaf\VendraTenant`.

=== misaf/vendra-delivery/core rules ===

## Vendra Delivery

The `misaf/vendra-delivery` package owns delivery zones, delivery windows, bookable dates, fee rules, the delivery scheduled against a placed order, and the Filament administration UI for all of them.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (the calendar rules `advance_days` and `same_day_cutoff_hour`) live in `Settings\DeliverySettings` (group `delivery`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageDeliverySettings` edits them in the admin System cluster; read them with `resolve(DeliverySettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep delivery domain code inside `packages/vendra-delivery` using the `Misaf\VendraDelivery` namespace.
- `DeliveryZone` is a distance band anchored to its own origin, `DeliverySlot` is a window of the day, and `Delivery` is where and when one order travels plus the fee snapshot it was charged.
- Point the dependency arrow delivery → order, never back. `misaf/vendra-order` must not know this module exists; a delivery references its order, and the order keeps its own `delivery_amount` snapshot.
- Reuse `misaf/vendra-address` for addresses. Never model a second address, and never copy address fields onto a delivery beyond the recipient name.
- Keep zone matching a read: `DeliveryZoneMatcher` decides nothing and records nothing, so it stays a plain service. Only `ScheduleDeliveryAction` writes.
- Consult bands in `position` order — tightest radius first — and let the first band that covers the point price the delivery. A band without `max_distance_km` is the outermost catch-all.
- Refuse to schedule a quote whose `requires_quote` is true. An address the studio prices by hand must reach a human, never a guessed fee.
- Treat the fee on a delivery as a snapshot: re-pricing a zone later never rewrites what a customer was charged.
- Derive tenant awareness through `misaf/vendra-support`. Apply `BelongsToTenant` to all three models and register their tables with `TenantTableRegistry`.
- Keep zones, windows, and fees as tenant business data in the administration UI, and the calendar rules in `DeliverySettings`.
- Keep `DeliveryZoneResource`, `DeliverySlotResource`, and `DeliveryResource` in the shared `SalesCluster` under `src/Filament/Clusters/Resources`, with forms in `Schemas` and tables in `Tables`.
- Keep the resources ungrouped and assign `$navigationSort` from `NavigationPriority::DeliveryZones`, `NavigationPriority::DeliverySlots`, and `NavigationPriority::Deliveries`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Keep deliveries uncreatable by hand in the administration UI; checkout schedules them.
- Use `DeliveryZonePolicyEnum`, `DeliverySlotPolicyEnum`, and `DeliveryPolicyEnum` as permission sources, and update `PermissionPolicySeeder` when abilities change.
- Update English, German, and Persian translation files together and keep their keys in parity.
- Add focused Pest coverage for band matching, the same-day cutoff, scheduling, migration constraints, policies, and Filament registration.
- Keep architecture expectations enforcing that `Misaf\VendraDelivery` does not use `Misaf\VendraTenant` or `Misaf\VendraProduct`.

=== misaf/vendra-delivery-api/core rules ===

## Vendra Delivery API

The `misaf/vendra-delivery-api` package owns API Platform resources (`ApiResource` DTOs), state providers and processors, and service-provider wiring for `misaf/vendra-delivery`.

- Keep delivery API code inside `packages/vendra-delivery-api` using the `Misaf\VendraDeliveryApi` namespace.
- Keep delivery models, migrations, factories, policies, seeders, zone matching, scheduling rules, and Filament UI in `misaf/vendra-delivery`; this package only serializes and routes them.
- Expose `/delivery/zones`, `/delivery/schedule`, and `/delivery/quotes`. Zones and the schedule are read-only; quoting is a `POST` because a pin is an input, not a lookup key.
- Keep quoting free of writes: it reserves nothing, so a storefront may call it on every drag of the map pin. Throttle it instead.
- Serialize translatable names as locale maps and amounts as integers in minor units alongside their `currencyCode`.
- Never let a client supply a fee. Fees come from the matched band; `requiresQuote` tells the storefront the studio prices that address by hand.
- Restrict collections to active bands and active windows in the links handler, not in the DTO.
- Do the Eloquent querying, hydration, and pagination in the state provider, not the DTO.
- Rely on the delivery models' support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep Pest architecture tests and focused resource/state-provider tests current.

=== misaf/vendra-document/core rules ===

## Vendra Document

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep document metadata ownership in `misaf/vendra-document`; User Profile exposes only an extension registry.
- Depend explicitly on `misaf/vendra-multimedia` for file persistence. Documents implement `HasMedia`, use a private single-file media collection, and must not add custom disk/path columns or raw `FileUpload` storage.
- Register `documents` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `DocumentPolicy`, `DocumentPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Documents vary by jurisdiction: keep type open, store ISO issuing country and structured JSON metadata, and avoid country-specific columns in User Profile.
- Store uploaded documents through Vendra Multimedia on a private disk by default. Never assume public visibility.
- Document fields are scalar and non-translatable unless explicitly listed in `$translatable`.

=== misaf/vendra-faq/core rules ===

## Vendra FAQ

The `misaf/vendra-faq` package owns frequently asked questions with categorization and the Filament admin UI for FAQ entries and categories.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep faq domain code inside `packages/vendra-faq` using the `Misaf\VendraFaq` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep API Platform serialization and API routes in `misaf/vendra-faq-api`.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraFaq')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

=== misaf/vendra-faq-api/core rules ===

## Vendra FAQ API

The `misaf/vendra-faq-api` package exposes `misaf/vendra-faq` domain models through API Platform for Laravel.

- Keep API code inside `packages/vendra-faq-api` using the `Misaf\VendraFaqApi` namespace.
- Use this package for API Platform resources (`ApiResource` DTOs), state providers, query parameters, service providers, and API tests.
- Import domain models from `Misaf\VendraFaq`; do not duplicate persistence or domain behavior in the API module.
- Keep Filament/admin UI in `misaf/vendra-faq`.
- Respect domain model tenancy. Tenant awareness is owned by `misaf/vendra-support` and derives from the bound `TenantResolver` (installing `misaf/vendra-tenant` enables it); there is no `tenant_aware` config toggle.
- Keep production API code tenant-provider agnostic: inherit tenancy through the `Misaf\VendraFaq` models and never reference `Misaf\VendraTenant` in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; architecture expectations remain scoped to the production `Misaf\VendraFaqApi` namespace.
- Expose `FaqResource` and `FaqCategoryResource` resources, and reference FAQ multimedia relations with `Misaf\VendraApi\ApiResource\ResourceReference`.
- Declare query parameters on the resource operations and apply them in the state provider.
- Add or update Pest tests for each resource operation, query parameters, and pagination.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraFaqApi')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-inquiry/core rules ===

## Vendra Inquiry

The `misaf/vendra-inquiry` package owns storefront contact enquiries — what a customer wrote in, and whether a person has written back — plus the Filament inbox for them.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (the occasion slugs the storefront contact form may send) live in `Settings\InquirySettings` (group `inquiry`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageInquirySettings` edits them in the admin System cluster; read them with `resolve(InquirySettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep inquiry domain code inside `packages/vendra-inquiry` using the `Misaf\VendraInquiry` namespace.
- `Inquiry` stores the sender's name, email, optional phone, optional occasion slug, the message verbatim, its status, and where it came from.
- Store the message exactly as it was written: it is evidence of what a customer asked for, so never trim, reformat, or interpret it on the way in.
- Keep this a contact inbox, not a ticketing system. There are no threads, assignees, SLAs, or canned replies here; a person answers by email.
- Keep the sender's own words out of `$translatable`: a customer's message and name are user data in one language, stored in scalar columns.
- Treat `occasion` as a stable slug chosen from `InquirySettings::$occasions`, and let the storefront translate it for display.
- Keep enquiries uncreatable from the administration UI: they arrive from the storefront through `SubmitInquiryAction`. The action does not validate; its caller does (the storefront API through `misaf/vendra-inquiry-api`'s `SubmitInquiryRequest`).
- Status is a Spatie model-states machine in `States\` (`Open` stored as `new`, `Answered`, `Closed`), allowing every move between different statuses. Track the reply with `markAnswered()`, `close()`, and `reopen()`; `AnswerInquiryTransition` stamps `answered_at` and `ReopenInquiryTransition` clears it. Filament actions are visible when `canTransitionTo()` allows their target.
- Derive tenant awareness through `misaf/vendra-support`. Apply `BelongsToTenant` to `Inquiry`. Never assign `tenant_id` directly or add a `tenant_aware` config toggle.
- Keep `InquiryResource` in the shared `CustomersCluster` under `src/Filament/Clusters/Resources`, with forms in `Schemas`, tables in `Tables`, and status changes in `Actions`.
- Keep `InquiryResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Inquiries`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Badge the navigation with the count of enquiries still waiting for a reply.
- Use `InquiryPolicyEnum` as the permission source, and update `PermissionPolicySeeder` when abilities change.
- Update English, German, and Persian translation files together and keep their keys in parity.
- Add focused Pest coverage for submission validation, the status transitions, migration constraints, policies, and Filament registration.
- Keep architecture expectations enforcing that `Misaf\VendraInquiry` does not use `Misaf\VendraTenant`.

=== misaf/vendra-inquiry-api/core rules ===

## Vendra Inquiry API

The `misaf/vendra-inquiry-api` package owns API Platform resources (`ApiResource` DTOs), state processors, and service-provider wiring for `misaf/vendra-inquiry`.

- Keep inquiry API code inside `packages/vendra-inquiry-api` using the `Misaf\VendraInquiryApi` namespace.
- Keep the inquiry model, migration, factory, policy, seeder, status transitions, and Filament inbox in `misaf/vendra-inquiry`; this package only validates and routes.
- Expose exactly one operation: `POST /support/inquiries`.
- Keep the operation unauthenticated but throttled — anyone may write to a shop — and answer `204` with `output: false`.
- Never expose a read operation for enquiries. What customers wrote in is inbox material for the studio, not a public collection.
- Capture the source and the sender's locale from the request rather than the body, so neither can be spoofed.
- Mirror `SubmitInquiryAction`'s rules in `SubmitInquiryRequest` so the storefront gets the same answer the action would give, and delegate the write itself to that action.
- Enforce the current store's `InquirySettings::$occasions` allow-list in `SubmitInquiryProcessor`, where the HTTP operation and the MCP tool meet: `SubmitInquiryRequest::RULES` is a constant and cannot read configuration.
- Give input DTOs with multi-word properties an explicit `#[SerializedName]`: the configured name converter otherwise maps camelCase wire names onto snake_case PHP properties and silently drops them.
- Rely on the inquiry model's support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep Pest architecture tests and focused resource/processor tests current.

=== misaf/vendra-language/core rules ===

## Vendra Language

The `misaf/vendra-language` package owns multi-language support with store and tenantless platform languages, database translation lines, and shared Filament UI components for Admin and Console resources.

- Keep `languages` and `language_lines` out of `TenantTableRegistry`: their null tenant id is a platform row, and `vendra-tenant:enable {tenant}` would backfill those rows and force the column NOT NULL. Register any new tenant-only table (a non-nullable `TenantSchema::addTenantColumn()`) there, preserving configured table names and connections.

- Keep language domain code inside `packages/vendra-language` using the `Misaf\VendraLanguage` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep the fresh-install create migration for `languages` and `language_lines` as the schema baseline. Tenant IDs are nullable, with separate uniqueness guards for tenantless language and translation rows.
- Follow the slim `Language` model conventions: tenant ownership via `BelongsToTenant`, an ICU-validated `locale` tag (web/BCP-47), a boolean `active`, an `is_default` flag, and a sortable integer `position`. There is no stored name, slug, description, or media — display names derive from the ICU catalog through `Misaf\VendraLanguage\Support\Locales` (`symfony/intl`). A row is installed; `active` determines whether it participates in language switches, translation locale lists, and tenant locale resolution.
- Keep package translation synchronization centralized in `TranslationCatalog` and `SyncLanguageLinesAction`. Discover only registered `vendra-*` translation namespaces from the Laravel file loader, flatten nested PHP translation arrays to dot-notation keys, and collect every locale provided by each installed package.
- Treat package files as import defaults and database language lines as user-owned overrides. Synchronization may create missing lines and add locale keys that are absent from an existing line, but it must never replace an existing database locale value, including an intentionally blank value. Keep synchronization idempotent, tenant-scoped through `BelongsToTenant`, and transaction-safe.
- Expose synchronization from both Languages and Language Lines list pages through the shared Filament action. Because it can create and update records, require both Language Line create and update authorization and report created, updated, and unchanged counts.
- When `misaf/vendra-localization` is installed, the service provider bridges the catalog into it: it feeds `supported_locales` and appends `TenantLocaleResolver` (the tenant default, lowest priority) to the resolver chain. Keep this optional and guarded — never hard-require localization, and never make `vendra-tenant` depend on this module.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Cover translation synchronization with focused tests for nested keys, all discovered package locales, preservation of customized and blank database values, missing-locale merging, idempotency, and action availability.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraLanguage')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-localization/core rules ===

## Vendra Localization

The `misaf/vendra-localization` package resolves the request locale for Laravel applications through a configurable chain of resolvers and locale middleware.

- Keep localization code inside `packages/vendra-localization` using the `Misaf\VendraLocalization` namespace.
- This package owns the `Contracts\LocaleResolver`, the resolver chain (`ChainLocaleResolver`, `AcceptLanguageLocaleResolver`, `QueryLocaleResolver`, `RouteLocaleResolver`, `UserLocaleResolver`), the `vendra.locale` middleware, `ProvidesVaryHeaders`, and `LocalizationServiceProvider`.
- Keep locale resolution generic and framework-level; do not embed domain-model assumptions. It has no domain models.
- Keep the module tenant-agnostic: never reference a concrete tenant provider such as `Misaf\VendraTenant`.
- Keep the resolver chain order and the `Vary` header behavior intentional and covered by tests; document precedence when adding a resolver.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraLocalization')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-multimedia/core rules ===

## Vendra Multimedia

The `misaf/vendra-multimedia` package owns multimedia and media library management (Spatie Media Library) and the Filament admin UI for multimedia/media records.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Stored media counts against the store plan's `PlanLimit::StorageMegabytesPerStore`: the provider registers the byte counter with `TenantUsageRegistry`, `ModelImageUpload::storageLimitRule()` fails validation for an oversized upload, `storageFullMessage()` shows the refusal as helper text once storage is full (the field stays enabled so images can be removed), and `MultimediaObserver::creating` refuses any other write past the limit. `MultimediaObserver::created()` reports each add with `recordAdded()`.

- Keep multimedia domain code inside `packages/vendra-multimedia` using the `Misaf\VendraMultimedia` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep the final Media Library schema in this package's single create migration, including optional tenant ownership. Do not publish Spatie's media migration separately.
- This package is the ecosystem's media platform and the sole carrier of `spatie/laravel-medialibrary`; that dependency is part of this package's public contract, not an implementation detail. Consumer modules require `misaf/vendra-multimedia` — never `spatie/laravel-medialibrary` directly — and may import Spatie media classes (`HasMedia`, `InteractsWithMedia`, `Media`) and Filament `SpatieMediaLibrary*` components on that basis.
- Never drop, swap, or major-bump `spatie/laravel-medialibrary` in a minor release of this package: a medialibrary major version bump is a multimedia major version bump. The consumer rule is enforced by the root `tests/Feature/PackageManifestConsistencyTest.php`.
- Consumer image UI uses `Filament\Forms\Components\ModelImageUpload`, `Filament\Infolists\Components\ModelImageEntry`, and `Filament\Tables\Columns\ModelImageColumn` from this package (default name `image`, shared `vendra-multimedia::attributes.image` label). Consumers chain `->collection(Model::MEDIA_COLLECTION)`, and the column's `->defaultImageUrl()`, at the call site.
- Keep API Platform serialization and API routes in `misaf/vendra-multimedia-api`.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep the read-only Filament resource under `src/Filament/Clusters/Resources`, delegate table configuration to `Tables/MultimediaTable.php`, and preserve its shared `ContentCluster` assignment. Do not add a form schema unless media records intentionally become editable here.
- Keep `MultimediaResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Multimedia`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraMultimedia')->not->toUse('Misaf\VendraTenant')`.

- Use `ResponsiveImageWidths` for storefront conversions that publish fixed candidate widths. The calculator excludes widths above the converted image width.

=== misaf/vendra-multimedia-api/core rules ===

## Vendra Multimedia API

The `misaf/vendra-multimedia-api` package exposes `misaf/vendra-multimedia` domain models through API Platform for Laravel.

Public multimedia responses include a `url`. Select `tenant_id` for media URL generation. Local public-disk URLs are relative to the API host; clients on another host must resolve them against the API origin.

- Keep API code inside `packages/vendra-multimedia-api` using the `Misaf\VendraMultimediaApi` namespace.
- Use this package for API Platform resources (`ApiResource` DTOs), state providers, query parameters, service providers, and API tests.
- Import domain models from `Misaf\VendraMultimedia`; do not duplicate persistence or domain behavior in the API module.
- Keep Filament/admin UI in `misaf/vendra-multimedia`.
- Respect domain model tenancy. Tenant awareness is owned by `misaf/vendra-support` and derives from the bound `TenantResolver` (installing `misaf/vendra-tenant` enables it); there is no `tenant_aware` config toggle.
- Keep production API code tenant-provider agnostic: inherit tenancy through the `Misaf\VendraMultimedia` models and never reference `Misaf\VendraTenant` in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; architecture expectations remain scoped to the production `Misaf\VendraMultimediaApi` namespace.
- Declare query parameters on the resource operations and apply them in the state provider.
- Add or update Pest tests for each resource operation, query parameters, and pagination.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraMultimediaApi')->not->toUse('Misaf\VendraTenant')`.

- Expose storefront image candidates only from public originals and public conversions. Read their measured dimensions from the registered responsive files.
- Keep customer uploads on the private disk and resolve their UUIDs only through customer- and tenant-scoped metadata queries. The public multimedia endpoints continue to expose public disks.

=== misaf/vendra-newsletter/core rules ===

## Vendra Newsletter

The `misaf/vendra-newsletter` package owns newsletter domain behavior and the Filament admin UI for newsletters and subscribers, plus the queued send pipeline, the public unsubscribe flow, and a self-registered scheduled send.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep newsletter domain code inside `packages/vendra-newsletter` using the `Misaf\VendraNewsletter` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, Filament resources, mail, jobs, actions, the unsubscribe controller/route, console commands, translations, config, and package bootstrapping.
- Follow existing model conventions: tenant ownership, soft deletes, typed casts, the `NewsletterStatusEnum` lifecycle (`draft` → `scheduled` → `sent`), factories, and typed query scopes (`Newsletter::due()`, `NewsletterSubscriber::subscribed()` / `unsubscribed()`).
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The newsletter module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant`, `Tenant::`, or the `tenants:artisan` command anywhere — models, migrations, factories, seeders, fixtures, jobs, or commands. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`. Keep the reusable Filament send button in `Filament/Clusters/Resources/Newsletters/Actions/SendNewsletterTableAction.php`; it delegates to the `Actions\SendNewsletterAction` domain action and is hidden once a newsletter is `sent`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Authorize the custom send action explicitly through `Gate::allows('send', $newsletter)`. Keep `NewsletterPolicy::send()` backed by the dedicated `send-newsletter` permission, seed new permissions through the package permission seeder, and prevent edits after a newsletter reaches `sent`.
- Keep subscriber email unique per tenant and `unsubscribe_token` globally unique. Creating an email that belongs to a soft-deleted subscriber must restore and resubscribe that row, update its name, and preserve its existing unsubscribe token through `Actions\SubscribeNewsletterSubscriberAction`.
- Keep the `newsletter_deliveries` receipt table in `create_newsletters_table.php`, created after newsletters and subscribers and dropped before them. Its unique `(newsletter_id, newsletter_subscriber_id)` constraint is the durable delivery-idempotency boundary.

### Sending pipeline

- Orchestrate sends through the `Actions\SendNewsletterAction` domain action. Lock the newsletter row in a database transaction, guard against stale or repeated sends, fan subscribed recipients out in chunks of `batch_chunk_size`, dispatch each `Jobs\SendNewsletterBatchJob` with `afterCommit()`, and mark the newsletter `sent` in the same transaction.
- Keep the queue layers split: `SendNewsletterBatchJob` (fan-out, `queue.timeout`) dispatches per-recipient `SendNewsletterEmailJob` (`queue.email_timeout`). Keep both jobs `ShouldBeUnique` with deterministic newsletter/recipient identifiers to suppress concurrent duplicate dispatches.
- In `SendNewsletterEmailJob`, reload tenant-scoped models, skip missing or unsubscribed recipients, then transactionally insert and lock the recipient's `newsletter_deliveries` receipt. Skip rows with `sent_at`; otherwise deliver `Mail\NewsletterMail` and stamp `sent_at`. A transport exception must roll back the receipt so the job remains retryable.
- Read all queue/batch settings (`batch_chunk_size`, `queue.connection`, `queue.name`, `queue.tries`, `queue.timeout`, `queue.email_timeout`) from `config/vendra-newsletter.php` through strict config accessors (`Config::integer`, `Config::string`). Rely on Spatie's tenant-aware queues to restore tenant context on the worker; do not stamp or query `tenant_id` manually.
- Keep the default batch and email timeouts at 30 seconds. When integrating with Horizon, preserve `job timeout < Horizon supervisor timeout < queue retry_after` (the host defaults are `30 < 60 < 90`) to avoid concurrent retries.

### Scheduled sending

- `Console\Commands\SendScheduledNewslettersCommand` dispatches due newsletters and wraps its query in `TenantResolver::eachTenant()` so each tenant's subscribers stay correctly scoped. The support contract owns the "run for every tenant" concern; never enumerate tenants here.
- The service provider self-registers the schedule via `callAfterResolving(Schedule::class, …)`, gated by config: skip when `schedule.enabled` is false, and use `schedule.cron` for the cadence. Scheduling lives in the package, not the host app.

### Unsubscribe

- Keep the public opt-out in `Http\Controllers\NewsletterUnsubscribeController` + `routes/web.php` (`vendra-newsletter.unsubscribe`) + `resources/views/unsubscribe.blade.php`. Resolve the subscriber by its `unsubscribe_token`; the current tenant is resolved from the request domain, so no tenant handling belongs in the controller. Opting out goes through `Actions\UnsubscribeNewsletterSubscriberAction`, which the admin subscription toggle also uses, paired with `ResubscribeNewsletterSubscriberAction`; an already unsubscribed row keeps its original `unsubscribed_at`.

### Conventions

- Add or update Pest tests for policy coverage, config/navigation/schedule behavior, translation parity, model contracts, the send pipeline, durable delivery receipts and failed-send rollback, per-tenant isolation, subscriber restoration, and the unsubscribe flow.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraNewsletter')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

- The optional `misaf/vendra-newsletter-api` package owns the public `POST /api/marketing/newsletter-subscriptions` endpoint. It delegates to this package’s subscribe and resubscribe actions, including restoring deleted subscribers; its 204 response exposes no subscriber data. Keep the existing token-based unsubscribe web flow and all sending behavior in this domain package.

- The newsletter status column is constrained to `NewsletterStatusEnum`.

=== misaf/vendra-newsletter-api/core rules ===

## Vendra Newsletter API

The HTTP subscription surface for `misaf/vendra-newsletter`.

- Keep API DTOs, validation, processors, providers, and HTTP tests in this package under `Misaf\VendraNewsletterApi`.
- Expose only `POST /api/marketing/newsletter-subscriptions`, accepting email and optional name and returning 204 without a body. Keep subscriber IDs, tenant IDs, tokens, and status private; do not add public subscriber reads or deletes.
- Collect denormalization errors so malformed typed input returns 422 rather than 500. Validate email and name, normalize email before calling domain actions, and limit the public operation to 10 requests per minute.
- Delegate writes to Newsletter's `SubscribeNewsletterSubscriberAction` and `ResubscribeNewsletterSubscriberAction` in one transaction. Repeat subscribed requests leave the row unchanged; opted-out and deleted subscribers can opt in again while keeping their token.
- Keep persistence, send jobs, Filament UI, and the token-based unsubscribe endpoint in `misaf/vendra-newsletter`.
- Inherit tenant scoping from the domain models through Support; never import a concrete tenant provider or accept client-selected tenancy.
- API Platform generates the routes from the resource. Register its directory and tag the processor in `NewsletterApiServiceProvider`.
- Run feature and package checks through host `composer test` with TIA, followed by PHPStan, Rector, Pint, and `git diff --check`.

=== misaf/vendra-order/core rules ===

## Vendra Order

The `misaf/vendra-order` package owns placed orders, their immutable line snapshots, cart-to-order conversion, the order lifecycle, and the Filament administration UI for inspecting and progressing orders.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (the order number prefix) live in `Settings\OrderSettings` (group `order`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageOrderSettings` edits them in the admin System cluster; read them with `resolve(OrderSettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep order domain code inside `packages/vendra-order` using the `Misaf\VendraOrder` namespace.
- `Order` owns the customer-facing number, optional polymorphic customer, lifecycle state, money snapshots in minor units, the optional payment gateway reference, and its lines. `OrderLine` is an immutable purchase snapshot.
- Never read the catalog from this module. Callers price the purchase and hand `PlaceOrderAction` a list of `OrderLineDraft` values; the action snapshots them. Products, variants, and other purchasable records are referenced only through the `sellable` polymorphic relationship.
- Reuse `misaf/vendra-cart` for pre-checkout state and `misaf/vendra-transaction` for payment gateways. Never re-implement carts, gateways, wallets, or ledgers here, and never add a separate checkout, payment, or bank-transfer package.
- Keep delivery scheduling, zones, and fee rules in `misaf/vendra-delivery`. This module only stores the resulting `delivery_amount` snapshot, so the arrow points delivery → order and never back.
- Derive tenant awareness through `misaf/vendra-support`. Apply `BelongsToTenant` to `Order`; lines inherit tenant isolation through their parent order. Never assign `tenant_id` directly or add a `tenant_aware` config toggle.
- Keep the lifecycle in `src/States` with `spatie/laravel-model-states`: pending → confirmed → completed, cancellable from either open state. Never add a status string column outside that state cast, and never widen the transition table without a domain reason.
- Every cancellation, including `Order::cancel()`, runs `States\CancelOrderTransition`, which locks the order and dispatches `Events\OrderCancelled` inside its transaction (not after commit) so stock listeners share the outcome. Never assign `Cancelled` to the status directly. `stock_deducted`, set through `PlaceOrderAction`'s `stockDeducted`, tells listeners the order holds stock.
- Treat placed orders as financial records: lines, amounts, and currency codes are written once by `PlaceOrderAction` and never edited afterwards. `OrderLinePolicy` denies create, update, and delete.
- Keep `OrderResource` in the shared `SalesCluster` under `src/Filament/Clusters/Resources`, with forms in `Schemas`, tables in `Tables`, lifecycle buttons in `Actions`, and lines exposed through the read-only relation manager.
- Keep `OrderResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Orders`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Display resolved customer records through a human-readable label (`username`, `name`, or `email`) and eager-load the polymorphic customer instead of exposing raw morph type and ID columns.
- Use `OrderPolicyEnum` and `OrderLinePolicyEnum` as permission sources, keep policies aligned with exposed Filament actions, and update `PermissionPolicySeeder` when abilities change.
- Update English, German, and Persian translation files together and keep their keys in parity.
- Add focused Pest coverage for the placement action, lifecycle transitions, migration constraints, policies, Filament registration, and configuration.
- Keep architecture expectations enforcing that `Misaf\VendraOrder` does not use `Misaf\VendraTenant` or `Misaf\VendraProduct`.

- Cart conversion locks and rechecks the persisted cart before creating an order. Empty or already consumed carts are rejected, including stale model instances. The cart token can be reused after adding new items.

- `Listeners\RestockCancelledOrder` belongs to this package and runs synchronously inside cancellation’s transaction. It aggregates lines using the provider-neutral `Misaf\VendraSupport\Contracts\StockRestorer` metadata, restores stock, then clears `stock_deducted`. No API package is required. Orders without deducted stock need no provider; deducted orders refuse cancellation when none is installed, preserving their status and stock flag.

=== misaf/vendra-order-api/core rules ===

## Vendra Order API

The `misaf/vendra-order-api` package owns API Platform resources (`ApiResource` DTOs), state providers and processors, checkout composition, and service-provider wiring for `misaf/vendra-order`.

- Keep order API code inside `packages/vendra-order-api` using the `Misaf\VendraOrderApi` namespace.
- Keep order models, migrations, factories, policies, seeders, states, and Filament UI in `misaf/vendra-order`; this package only serializes, routes, and composes them.
- Expose `OrderResource` and `OrderLine` under `/sales/orders` read-only, and checkout under `/sales/checkout`.
- Checkout claims an optional `Idempotency-Key` scoped to the tenant and customer inside the order transaction, before locking the cart. A matching committed request returns its order, and a different payload returns HTTP 409.
- Keep every operation authenticated with `middleware: 'auth:sanctum'` and a `policy` enforced by `CustomerOrderPolicy`; the collection and item queries are scoped to the caller in `OrderLinksHandler`.
- `PlaceOrderProcessor` maps the authenticated customer, checkout input, and optional replay header to `Actions\CheckoutAction`, and maps the returned order or refusal to the API response. The action coordinates the cart, catalog, delivery, and order packages in one transaction.
- Never accept money from the client. `CheckoutAction` reads names, prices, and stock from `misaf/vendra-product` and hands `OrderLineDraft` values to `PlaceOrderAction`; the client only chooses the cart, currency, gateway, payment reference, card message, and delivery details (recipient, own address, pin, date, slot).
- Never accept a delivery fee from the client. `CheckoutAction` prices the dropped pin through `misaf/vendra-delivery`'s `DeliveryZoneMatcher`, refuses a pin that band prices by hand, and schedules the delivery with `ScheduleDeliveryAction`; without a pin the order carries a zero delivery amount and nothing is scheduled. Zones, slots, and fees stay in `misaf/vendra-delivery`.
- Keep the order customer morph columns private (`customerType`, `customerId`); do not serialize raw `customer_type` or `customer_id`.
- Reject unsupported sellable types, missing prices, out-of-stock products, and unavailable gateways with a validation error rather than a partial order.
- Do the Eloquent querying, hydration, and pagination in the state provider, not the DTO.
- Rely on the order models' support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep user-facing processor errors in `vendra-order-api::messages` and update `en`, `de`, and `fa` together.
- Keep Pest architecture tests and focused resource/state-provider/policy tests current.

- Checkout locks the cart before loading its current items and commits the order, cart clearing, and delivery together. Invalid delivery slots, addresses, or booking dates leave the cart intact. Products must belong to an active category, matching catalog visibility; eligibility and unit prices come from `ProductPurchaseQuoter` in `vendra-product`, which loads the whole cart's products in one query. Checkout then takes the ordered stock through `DeductProductStockAction` in the same transaction, refusing the cart with `out_of_stock` if another checkout took it first, and records `stock_deducted` on the order. `Misaf\VendraOrder\Listeners\RestockCancelledOrder` returns the stock through the shared `StockRestorer` contract when the order is cancelled, only for orders with that flag, and clears it afterwards; this listener is registered by Order, independently of the API.

- Cancellation stock restoration belongs to `Misaf\VendraOrder\Listeners\RestockCancelledOrder`, using the shared `StockRestorer` contract and Product’s adapter. This API package does not register a stock listener. Cancellation works with Order and Product installed even when Order API is absent.

=== misaf/vendra-permission/core rules ===

## Vendra Permission

The `misaf/vendra-permission` package owns role and permission management built on top of Spatie Permission and the Filament admin UI for permissions and roles.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep permission domain code inside `packages/vendra-permission` using the `Misaf\VendraPermission` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- `Permission` and `Role` extend Spatie Permission models; the package's single final create migration conditionally includes `tenant_id` through `TenantSchema` and includes Vendra descriptions. Do not publish Spatie's base migration separately. Pennant features are scoped through the resolver's model class, never a concrete `Tenant`.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- A role's guard changes only through `Actions\ChangeRoleGuardAction`, which remaps its permissions by name under the new guard. Never rewrite `guard_name` on a `Permission` to follow a role, since permissions are shared between roles.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraPermission')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

=== misaf/vendra-phone/core rules ===

## Vendra Phone

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep phone ownership in `misaf/vendra-phone`; never add phone tables or imports to `vendra-user-profile`.
- Register `phoneNumbers` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `PhoneNumberPolicy`, `PhoneNumberPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Use `ysfkaya/filament-phone-input` with ISO country state and canonical E.164 number storage. Do not implement a competing free-text phone input.
- Preserve international flexibility through open phone type strings and metadata.
- Each user profile has exactly one primary phone number (`is_primary`), kept by the synchronous `Observers\PhoneNumberObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `primary_profile_guard` unique index backs it in the database.

=== misaf/vendra-product/core rules ===

## Vendra Product

The `misaf/vendra-product` package owns products, product categories, and pricing and the Filament admin UI for products, categories, and prices.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Creating a product counts against the store plan's `PlanLimit::ProductsPerStore`: the provider registers the `TenantUsageRegistry` counter, `ProductLifecycleObserver::creating` refuses a product past the limit on every path, `CreateProduct` shows the refusal as a notification, and `Actions\Concerns\DisablesAtProductLimit` disables `CreateProductPageAction` and `DuplicateProductTableAction` with the refusal as a tooltip at the cap. `ProductLifecycleObserver::created()` reports each add with `recordAdded()`.

- Keep product domain code inside `packages/vendra-product` using the `Misaf\VendraProduct` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep API Platform serialization and API routes in `misaf/vendra-product-api`.
- `Services\ProductPurchaseQuoter::quote()` owns purchase eligibility and catalog pricing (active category, stock, the newest price in the currency, since prices are append-only history) and returns a `Data\ProductPurchaseQuote` or an `Enums\ProductPurchaseRefusalEnum` case per request, loading products in one query. Checkout callers reuse it rather than re-deriving the rules; keep cart, order, and API types out of it.
- The product form stores an optional `featured_rank` independently of the catalog position. Duplicated products start with no featured rank.
- Price records can carry a compare-at amount in minor units and optional sale dates. A promotion is active when the compare-at amount exceeds the selling price and the current time falls in the start-inclusive, end-exclusive window. The selling price continues to drive purchase quotes.
- Take stock with `Actions\DeductProductStockAction` (locks products in id order, rechecks under the lock, all or nothing, throws `Exceptions\InsufficientProductStockException`, switches `in_stock` off with the last unit) and return it with `Actions\RestockProductsAction`. Never decrement `quantity` inline.
- Duplicate products only through `Actions\DuplicateProductAction`, which copies the record with unique copy names and slugs, prices, media, attribute selections, and tags in one transaction. `DuplicateProductTableAction` delegates to it; do not rebuild the copy in Filament hooks.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Keep product tags isolated with `Product::TAG_TYPE` (`product`). Only render tag form/table components when `TagIntegration::isAvailable()` is true.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraProduct')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

- `Support\ProductStockRestorer` binds `Misaf\VendraSupport\Contracts\StockRestorer`, supplies Product’s morph alias, and delegates restoration to `RestockProductsAction`. It preserves tenant scoping, restores soft-deleted products, and leaves `in_stock` unchanged. Product imports no Order or Order API types.

- Generate square category renditions and a 2400-pixel product rendition through the existing media-library conversions. Cap responsive widths at the converted image width.

=== misaf/vendra-product-api/core rules ===

## Vendra Product API

The `misaf/vendra-product-api` package exposes `misaf/vendra-product` domain models through API Platform for Laravel.

- Keep API code inside `packages/vendra-product-api` using the `Misaf\VendraProductApi` namespace.
- Use this package for API Platform resources (`ApiResource` DTOs), state providers, query parameters, service providers, and API tests.
- Import domain models from `Misaf\VendraProduct`; do not duplicate persistence or domain behavior in the API module.
- Keep Filament/admin UI in `misaf/vendra-product`.
- Respect domain model tenancy. Tenant awareness is owned by `misaf/vendra-support` and derives from the bound `TenantResolver` (installing `misaf/vendra-tenant` enables it); there is no `tenant_aware` config toggle.
- Keep production API code tenant-provider agnostic: inherit tenancy through the `Misaf\VendraProduct` models and never reference `Misaf\VendraTenant` in resources, state providers, or query parameters. Feature tests may use a concrete tenant factory solely to establish tenant context; architecture expectations remain scoped to the production `Misaf\VendraProductApi` namespace.
- Declare query parameters on the resource operations and apply them in the state provider.
- The featured storefront collection uses the public Product resource, scoped to non-null featured ranks and ordered by rank then product ID.
- Publish promotion fields on standalone and embedded price resources only while `ProductPrice::hasActivePromotion()` is true.
- Use `/catalog/product-stock` for stock refresh. Select only the product ID, stock flag, and quantity and apply the same active-category and tenant constraints as the catalog.
- Add or update Pest tests for each resource operation, query parameters, and pagination.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraProductApi')->not->toUse('Misaf\VendraTenant')`.

- Use the category name translations as fallback alt text for embedded category media. Preserve any supplied localized alt text from the asset.

=== misaf/vendra-reseller/core rules ===

## Vendra Reseller

The `misaf/vendra-reseller` package owns the **reseller domain and the reseller self-service panel**. A reseller is billed for one or more stores, so this package sits above `misaf/vendra-store` and below `misaf/vendra-console`.

- Keep reseller code inside `packages/vendra-reseller` using the `Misaf\VendraReseller` namespace.
- **A reseller spans several tenants, so the reseller panel runs outside the tenant middleware stack.** Never assume a current tenant here; scope queries by reseller, and resolve the acting reseller through `Filament\Concerns\InteractsWithCurrentReseller` rather than re-deriving it per page.
- `Models\Reseller` is the platform's `SubscriptionSubscriber`. Plan limits and store quotas are answered by `misaf/vendra-subscription` and `Misaf\VendraStore\Support\StoreQuota`; do not reimplement limit arithmetic in a page, widget, or action. Store suspension and reactivation for billing go through `Support\ResellerStoreSuspender`, bound as the subscription package's `SubscriptionUnitSuspender`; the model never calls store actions. `Support\ResellerPlanUsageGuard`, bound as `PlanUsageGuard`, refuses a new, renewed or scheduled plan whose limits any of the reseller's stores already exceeds (through `TenantUsageRegistry`) or that drops `custom_domain` while a store uses one. `Listeners\NotifyDroppedPlanChange` emails the reseller when a renewal drops an outgrown scheduled downgrade, and the expiry reminder already warns when the scheduled downgrade no longer fits. A reseller that has outgrown its current plan cannot renew on it: `Listeners\WarnResellersOfOutgrownPlan` emails it once per period on `PlanEntitlementsChanged`, the reminder asks it to change plan, and the Billing page, renew action and `PlanSummary` read `PlanCoverage::renewalBlocked()`. `Listeners\WarnResellerOfStoreLimit` sends each store, limit and threshold once per subscription period. `Support\ResellersOverPlan` finds resellers whose stores no longer fit their active plan. The Billing page and renew action read the next plan from `PlanCoverage::renewalPlan()` and flag a scheduled downgrade the stores have outgrown. `Reseller::withPlanFeature()` scopes resellers whose active plan includes a `PlanFeature`. The billing plan picker disables plans `PlanCoverage::covers()` rejects and lists the chosen plan's store allowance, per-store limits and features, and the store table adds a toggleable usage column per `PlanLimit`.
- Each reseller has exactly one main account: `resellers.user_id` (required, unique) points at a canonical user (`misaf/vendra-user`, `tenant_id` null) — there is no membership pivot. The `reseller` guard uses the `reseller` provider (`tenantless-eloquent` driver, `tenant_id IS NULL` on every lookup) and the `reseller` password broker, whose reset tokens live in `reseller_password_reset_tokens` rather than the tenant-facing `password_reset_tokens` or the console panel's `console_password_reset_tokens`, so neither a tenant row sharing an email nor the console panel can win a login or consume a reseller reset token. Reseller panel access requires being the main account of an active, non-offboarded reseller, enforced by `Auth\ResellerPanelAccessResolver` registered from `Providers\ResellerServiceProvider` into `vendra-user`'s `PanelAccessRegistry`; the acting reseller resolves through `Models\Reseller::forUser()`. Account operations: passwords change through `vendra-user`'s `UpdateUserPasswordAction`, emails through `UpdateResellerUserEmailAction`, and `ReplaceResellerUserAction` creates a successor through `CreateUserAction` and repoints `user_id` — the former identity is never deleted. There is no separate account disable: `SetResellerActiveAction` locks the account out. User creation keeps `tenant_id` null even inside a tenant context, and `Reseller::user()` lifts the tenant scopes so the account resolves inside one. A reseller holds no name, description, slug, or contact email: display it through `Reseller::displayName()`/`displayNames()` (its main account's email) and notify through `notifyContact()` — never re-add identity columns to `resellers` or copy user fields onto it.
- Two-factor authentication is optional on the reseller panel: it registers Filament's `AppAuthentication` provider with recovery codes, the reseller turns it on from the profile page, and the login challenges only a user who did. Console staff remove a lost authenticator from the reseller row; there is no reseller-side reset.
- Deleting a reseller is not an `->delete()`. `Actions\OffboardResellerAction` is the only supported path — the model's `deleting` hook throws for a reseller that was never offboarded, and `Events\ResellerOffboarded` is what downstream work listens to.
- Money reaches a reseller's platform wallet (`Reseller::wallets()`, tenantless) only through `Actions\CreditResellerWalletAction`; `Listeners\RenewAfterWalletDeposit` retries an expired or past-due auto-renewing plan when a deposit is approved. The `Filament\Pages\Billing` page and its `Billing\Actions\` delegate to the subscription engine's `ChangeSubscriptionPlanAction`, `RenewSubscriptionAction` and `SetSubscriptionAutoRenewAction`, quote changes with `PlanChangeQuote`, and refuse a charge the wallet cannot cover, tax included, before starting it. `Reseller::billingDetails()` is the invoice buyer (`billing_name`/`billing_address`/`tax_id`, set only through `Actions\UpdateResellerBillingDetailsAction`); `Listeners\NotifyInvoiceIssued` emails issued invoices and `Filament\Pages\Invoices` lists and downloads them.
- Change a reseller's `active` flag through `Actions\SetResellerActiveAction`, never a direct write; it refuses offboarded resellers.
- Subscription reactions are wired in `Providers\ResellerServiceProvider`: the subscription engine raises only generic lifecycle events, and this package turns them into reseller behaviour (`NotifyActivatedSubscriber`, `RemindExpiringSubscriber`, `SuspendSubscriberStores`, `NotifyDroppedPlanChange`, and `WarnResellerOfStoreLimit` for the store package's `StoreLimitApproached`). Explicit cancellation and grace expiry both suspend stores; reactivation clears billing suspension through the subscriber contract. Add a new reaction as a listener here, not as domain logic inside the subscription engine, and do not also register these listeners in the host app.
- **Scoping to the acting reseller belongs in `StoreResource::getEloquentQuery()`, not in the table.** The table, the record actions, and global search all build on it, so scoping one of them leaves the others open. A user with no resolvable reseller must see *nothing*: offboarding soft-deletes the `Reseller` while the user's identity and membership can still sign in, and `where('reseller_id', null)` is `whereNull` to Eloquent — every store the platform owns directly.
- Reseller widgets and store filters may present quota, subscription, derived store status, and deployment status only for the acting reseller. Reuse `StoreQuota`, subscriber methods, `Store::status()`, and `StoreStatusCounts` (one grouped query) for per-status counts; do not expose container-runtime health, logs, or platform recovery controls.
- Store work is delegated, not duplicated: the panel's resources extend `misaf/vendra-store`'s `CreateStorePage`, `StorefrontConfigurationFields`, and its `DomainsRelationManager` with the alias actions (`AddDomainAliasTableAction`, `RemoveDomainAliasTableAction`; the primary domain never changes), `StoreStatusOverview` (subclassed to count `Store::ownedBy()` the acting reseller) and `StorePlanUsage`. The only reseller-specific part is which reseller is resolved. `Console\Commands\ProvisionStoreCommand` calls `ProvisionStoreAction` for the same reason.
- Store creation collects managed image and slug and deploys with sample storefront details; the tenant's admin Storefront settings page owns later contact, location, and business edits. Keep those fields out of the reseller Store Edit form.
- Panel registration lives in `Providers\ResellerPanelServiceProvider`; domain wiring (the console command and the event listeners) lives in `Providers\ResellerServiceProvider`. Keep the two apart.

- Reseller registration uses email and `vendra-user`'s `Support\UserRules::password()`. Store provisioning uses `UserRules::username()` for the store administrator. An omitted `--password` is generated by `PasswordGenerator::generate()`, never a local `Str::password()`. Keep required fields, confirmation, and scoped uniqueness at the caller.

=== misaf/vendra-socialite/core rules ===

## Vendra Socialite

The `misaf/vendra-socialite` package adds optional OAuth social login (Google, GitHub) to Vendra user panels, built on `dutchcodingcompany/filament-socialite`. It is a one-way add-on: it depends on `misaf/vendra-user`, but `misaf/vendra-user` never depends on it.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep socialite code inside `packages/vendra-socialite` using the `Misaf\VendraSocialite` namespace.
- This module owns the `SocialiteUser` model (tenant-aware, mapping the `socialite_users` table), the `create_socialite_users_table` migration, the `Support\SocialiteRegistrar` plugin factory, and `SocialiteServiceProvider`.
- Never move socialite behaviour back into `misaf/vendra-user`; the whole point is that requiring this package — and only this package — enables social login.
- Register the `filament-socialite` plugin on the panels configured in `config/vendra-socialite.php`; do not wire it in unrelated panel providers.
- `SocialiteUser` extends the package base model and adds `BelongsToTenant`, overriding the base's `findForProvider`/`createForProvider` (which use `self`) so lookups and inserts honour the tenant scope.
- Derive tenant awareness from `misaf/vendra-support` (`BelongsToTenant`, `TenantSchema`), never a concrete tenant provider.
- Provider credentials live in the host `config/services.php` (`google`, `github`); the module only wires the buttons and account handling.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraSocialite')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-store/core rules ===

## Vendra Store

The `misaf/vendra-store` package owns the **ecommerce Store domain**: the concrete tenant model, its domains, and its storefront lifecycle. A Store *is* the tenant (`Models\Store implements Misaf\VendraTenant\Contracts\TenantContract`) — there is no separate tenant row and no `Store -> Tenant` hop. It decides when a store's storefront should be deployed, started, stopped, or destroyed, and what it should contain. It does not decide how a runtime is made to agree — that is an adapter's job.

- Keep store and storefront code inside `packages/vendra-store` using the `Misaf\VendraStore` namespace.
- `Models\Store` is the application's tenant, wired through `config/vendra-tenant.php` (`model`) and `config/multitenancy.php` (`tenant_model`, `tenant_finder`). `Store::accessible()` is the request-serving boundary — active, provisioning-ready, not billing-suspended — and both `StoreDomainFinder` and the resolver's search options go through it.
- A store's condition lives in three columns written by three concerns — `provisioning_status`, `active`, `billing_suspended_at`. `Store::status()` derives the single `Enums\StoreStatus` reading (Pending, Provisioning, Active, Suspended, Failed) and `Store::scopeWithStatus()` is that same rule as SQL. Never persist a status column beside them, and keep the accessor and the scope in step. Write `active` through `Actions\SuspendStoreAction`/`ReactivateStoreAction` and `billing_suspended_at` through `Actions\SuspendStoreForBillingAction`/`ReactivateStoreForBillingAction`; each settles the storefront's desired state through `AlignStorefrontWithStoreAction`, so never mark a deployment's desired state beside them.
- `StoreStatus`, `StorefrontDeploymentStatus` and `StorefrontDesiredState` own their badge label (`vendra-store::enums.*`) and color through Filament's `HasLabel`/`HasColor`. Panels return the enum from `->state()` and pass the enum class to filter `->options()`; never re-translate them with `formatStateUsing()` or per-panel lang keys.
- `stores.locale`/`timezone` reach the tenancy engine through `TenantContract::getTenantLocale()`/`getTenantTimezone()`, never by the engine naming a Store; blank or null means "keep the platform's". `stores.currency` is read through `resolvedCurrency()` and falls back to `money.defaultCurrency`. `stores.metadata` is a free-form platform annotation bag — anything the platform queries earns a column instead. Store *settings* are the tenant-scoped `spatie/laravel-settings` rows, not a column here.
- Two row-ownership columns, two mechanisms, and they must not be confused. Reusable domain packages own their rows through the **neutral `tenant_id`** and `Misaf\VendraSupport\Tenancy\BelongsToTenant`; records that describe the Store itself (`store_domains`, `storefront_deployments`) carry **`store_id`**. `StoreDomain` uses `Concerns\BelongsToStore` and `Scopes\StoreScope`; `StorefrontDeployment` remains unscoped so fleet-wide commands can see every deployment. Never add `store_id` to a reusable package's table, and never register a `store_id` table in the support `TenantTableRegistry`.
- `Services\StoreDomainFinder` is the adapter behind the engine's `Misaf\VendraTenant\Contracts\HostTenantFinder` port and the Spatie `tenant_finder`. Host-to-store mapping lives here, never in `misaf/vendra-tenant`.
- A registered, active `*.trycloudflare.com` domain alias also serves the admin panel of its accessible store for temporary quick tunnels. Other storefront domains do not serve the admin panel directly.
- Every active `StoreDomain` resolves its store; exactly one per store is `is_primary`, its canonical host and the one the panels show, enforced by the `store_domains_primary_store_unique` guard over live rows. `CreateStoreAction` makes the first domain primary and it stays primary for the life of the store — nothing replaces, demotes or removes it; read it through `Store::primaryDomain()`, and the other active domains through `Store::aliasDomains()`.
- Add aliases with `Actions\AddStoreDomainAliasAction` (its caller normalizes and validates the domain with `StoreDomain::activeDomainRules()`) and retire one as trashed history with `Actions\RemoveStoreDomainAliasAction`, which refuses the primary. The storefront's Traefik rule lists the primary and every alias, the `io.vendra.aliases` label records the alias set, and reconciliation treats a different observed set as drift. Both force a redeploy, because container labels cannot be edited in place.
- `Jobs\CompleteStoreProvisioningJob` only owns queue concerns (tries, backoff, the request context); the checkpointed provisioning steps live in `Actions\CompleteStoreProvisioningAction`, and failures are recorded by `Actions\FailStoreProvisioningAction`, which never downgrades a ready store. Skip `ShouldBeUnique` so a stale dispatch lock cannot suppress recovery. Serialize execution per store with `WithoutOverlapping`. Keep the steps outside a transaction: each saves its own checkpoint so a retry resumes after the last finished one.
- Administrator-driven availability changes use `SuspendStoreAction` / `ReactivateStoreAction`; failed tenant provisioning recovery uses `RetryStoreProvisioningAction`. Storefront redeploy/retry use `RedeployStoreStorefrontAction` / `RetryFailedStorefrontDeploymentAction` and the existing jobs and transitions.
- `OffboardStoreAction` is the supported business removal path: require an audit reason, preserve prior state in metadata, inactivate, and soft-delete so observer-driven storefront shutdown and historical data retention remain intact. Restore only through `RestoreOffboardedStoreAction`, which revalidates reseller quota and provisioning readiness. Force deletion is infrastructure cleanup, not an administrator workflow.
- `Contracts\StorefrontProvisioner` is the port to whatever actually runs a storefront. Every value crossing it is typed (`StorefrontProvisionRequest`, `StorefrontProvisionResult`, `StorefrontReference`, `StorefrontObservation`) — do not widen a method to an array parameter or return. Nothing on the interface mentions containers, because an implementation need not use them.
- `Services\ContainerStorefrontProvisioner` is the one implementation today, bound in `StoreServiceProvider::packageRegistered()`. Its runtime adapter resolves the configured driver through `Misaf\LaravelDockerEngine\ContainerManager`; callers type-hint the storefront contract and must never branch on Docker versus Podman.
- Deleting a store settles its storefront, and that cascade lives in `Observers\StoreObserver` because there is no single delete path: the console table, the reseller table, and the reseller package's `OffboardResellerAction` all delete stores directly. A **soft delete** records `StorefrontDesiredState::Stopped` and queues `ReconcileStorefrontJob`, so restoring the store is a start rather than a redeploy; a **force delete** queues `DestroyStorefrontJob`, which is addressed by **slug** because the deployment row goes with the store's cascade before the worker runs. Never put this back into a delete path a caller has to remember to use.
- Convergence compares image *and* domain against what the container is actually labelled with. Both are fixed at creation, so both are drift only a replacement can fix; an unobserved value is not drift.
- Idempotence is contractual: `provision()` twice leaves one storefront, `start()` on a running one succeeds, `stop()` on a stopped one succeeds, `destroy()` on an absent one succeeds. Reconciliation and retry depend on this.
- Reconciliation compares the inspected `io.vendra.configuration-fingerprint` label with the fingerprint of the saved deployment configuration and checks image and domain drift before starting a stopped container. Changed containers are replaced; unchanged ones are started. Log reads require the same platform ownership label as lifecycle operations.
- `observe()` must never report "absent" for a runtime it could not reach — a converge pass would read that as a missing storefront and rebuild a healthy one.
- Panel observation/log reads use `Support\StorefrontRuntimeSnapshots`, which throttles collection through `RecordStorefrontRuntimeSnapshotJob` on the `storefronts` queue. Only `RecordStorefrontRuntimeSnapshotAction` on the worker accesses the provisioner. Central-cache snapshots contain plain arrays, expire after 30 seconds, and are keyed by deployment intent; synchronous queue connections must never run panel reads inline.
- Status changes go through `StorefrontDeployment`'s `markProcessing()`/`markReady()`/`markRequested()`/`markFailed()`, which enforce the `Enums\StorefrontDeploymentStatus` transition table. Never `forceFill(['status' => ...])`. A job attempt that throws with retries left stays `Processing`; only `ProvisionStorefrontJob::failed()` writes `Failed`.
- The flow is `RequestStorefrontDeploymentAction` → `ProvisionStorefrontJob` → `StorefrontDeployment`; reconciliation and retry share `StorefrontDeploymentDispatchCommand`. Add a new entry point by reusing that flow, not by dispatching provisioning from a new place.
- `CreateStorePage` treats only an explicit `create_storefront=false` as an opt-out. The console form exposes that toggle; reseller creation remains mandatory. Opting out creates the store and domain without a `StorefrontDeployment`. A requested storefront records image and slug with sample contact, location, and social details and deploys when the runtime is configured. The tenant administrator edits those details on the admin Storefront settings page, whose per-language names (`GeneralSettings::$name`) replace the deployed `name` locale by locale; `StorefrontConfigurationMap::EDITABLE_FIELDS` no longer carries the English and Persian name fields.
- `Models\StorefrontImage` is the administrator-managed catalog of approved immutable container references (an `image` reference and optional `notes`). A deployment references one catalog row and provisioning/reconciliation use that row, never `STOREFRONT_IMAGE` environment variables. Inactive images are unavailable for new deployments but remain valid for existing ones.
- Whether the platform is creating stores at all is `Settings\StoreCreationSettings` (group `store_creation`, `global` repository), read directly as `->open`. Both panels that create stores read it — the console as the whole gate, the reseller panel alongside the reseller's own subscription — which is what keeps `misaf/vendra-reseller` from ever pointing at `misaf/vendra-console`. Console users edit it on the console's platform settings page.
- `StoreServiceProvider` registers `StoreCreationSettings` and this package's `database/settings` migrations with `RegistersSettings`; the host's `config/settings.php` lists no package class.
- Read every storefront setting through the injected `Support\StorefrontSettings` value object. It is bound with `bind()`, not `singleton()`, so a config change is picked up on the next resolve — keep it that way, and do not add `Config::get('vendra-store.*')` calls elsewhere.
- **This package must not depend on `misaf/vendra-reseller`.** The reseller domain sits above the store, so the billing reseller arrives through `Contracts\StoreResellerResolver` (default `Support\NullStoreResellerResolver`, rebound by the reseller package) and store creation takes a reseller typed `(Model&SubscriptionSubscriber)|null` — `ProvisionStoreAction::execute(..., ?SubscriptionSubscriber $reseller = null)`, `CreateStorePage::resolveReseller()`. `stores.reseller_id` is a plain nullable indexed column with no cross-package foreign key; `$store->reseller()` and `$reseller->stores()` are both registered by `misaf/vendra-reseller`. The host's `tests/Feature/ArchTest.php` and `tests/Feature/PackageDependencyGraphTest.php` enforce this.
- `Actions\AssignStoreResellerAction` moves a store between billing resellers, or to none. It names no reseller class — the reseller is a `SubscriptionSubscriber` and only `stores.reseller_id` records which one — and it takes the same row lock and `StoreQuota` check as creation, because a reassignment consumes a slot in the receiving plan. Re-selecting the reseller a store already has is a no-op, never a quota failure.
- A null reseller is not an error: it is a store the platform console owns directly. Quota checks go through `Support\StoreQuota`, which types its subscriber as `SubscriptionSubscriber` and is skipped entirely when there is no reseller.
- Quota enforcement re-reads the reseller under a row lock before counting; two concurrent creates would otherwise both pass the plan limit.
- `Support\StoreTenantEntitlements` is the bound `TenantEntitlements`: a store's entitlements come from its billing reseller's plan (the latest one while lapsed), a console-owned store or an unresolvable reseller is unrestricted, and a reseller with no subscription is allowed nothing. A domain outside `*.{storefront.base_domain}` is custom (`StoreDomain::isCustom()`; nothing is custom without a base domain) and needs `PlanFeature::CustomDomain` in `CreateStoreAction` (via `StoreQuota::assertCanUseDomain()`), and `AddStoreDomainAliasAction`, which also locks the store row and checks `PlanLimit::DomainsPerStore`, and `AddDomainAliasTableAction` is disabled with the refusal as a tooltip once a store is at that limit. `assertCanAdd()` locks the store row before counting, so creates inside a transaction cannot race past a limit. `recordAdded()` fires `Events\StoreLimitApproached` (after commit) once an add crosses 80% or 100% of a limit.

- Storefront analytics events are written by `RecordStorefrontAnalyticsAction` under the resolved store ID. The host collector validates the browser event contract before calling it.
- Store provisioning status and storefront deployment status and desired state are constrained to their persisted enums.

### Panel and runtime boundaries

- Both panels extend `Filament\Pages\CreateStorePage`, which provisions the store, handles `SubscriptionLimitException` with notification and `Halt`, sends the administrator credentials, and requests the storefront. Each panel supplies `resolveReseller()`. The console resolves the selection and allows null, and the reseller panel uses the authenticated reseller.
- Store Edit exposes descriptive fields only. Use the existing authorized actions for billing reseller, tenant slug, domains, availability, provisioning and storefront state.
- Build the typed request with `StorefrontProvisionRequest::for($deployment)` to derive it from the saved deployment. Use its `configurationFingerprint()` for the runtime drift label.
- Select the Engine driver via `container.default` (`CONTAINER_DRIVER`) and its host via `DOCKER_HOST` or `PODMAN_HOST`. Keep runtime differences in configuration. An empty `STOREFRONT_LOG_DRIVER` omits the logging block. Degrade the health gate to running with a warning when the runtime cannot execute health checks.
- Only the `storefronts` queue worker holds the runtime socket. Keep Horizon off that queue. Containers use `traefik.*` for routing and `io.vendra.*` for ownership. Only manage owned containers, and fail when the configured proxy network is missing.

=== misaf/vendra-subscription/core rules ===

## Vendra Subscription

The `misaf/vendra-subscription` package is a **generic, subscriber-agnostic subscription engine**: it owns **plans** and **subscriptions** and their lifecycle primitives, and nothing else. It does NOT know about resellers, tenants, stores, users, or provisioning — those live in the host app, which is the sole consumer.

- Keep subscription code inside `packages/vendra-subscription` using the `Misaf\VendraSubscription` namespace.
- This package owns `Models\{Plan,Subscription,SubscriptionPayment,SubscriptionInvoice}`, `Enums\{PeriodUnit,SubscriptionStatus,SubscriptionPaymentStatus}`, `Exceptions\{PlanInUseException,SubscriptionPaymentException}`, `Database\Seeders\PlanSeeder`, and `SubscriptionServiceProvider`. `PlanSeeder` ships the default Free/Basic/Pro catalog and seeds it idempotently by slug; the console panel owns plan CRUD from there. Depend only on `misaf/vendra-support` (for `ShouldLogActivity`), `mpdf/mpdf` (invoice PDFs) and framework/Spatie packages — never on a domain provider such as `misaf/vendra-tenant`, `misaf/vendra-user`, or `misaf/vendra-permission`.
- **Subscriber decoupling:** `Subscription::subscriber()` is a generic `MorphTo` over `subscriber_type` / `subscriber_id`; the package never imports a concrete subscriber. Owning models define the inverse `morphMany`. Each host registers a stable morph alias for every subscriber model and migrates pre-alias FQCN values before using the alias. `SubscriptionFactory::forSubscriber($model)` stores the model's morph class, while a bare ID uses its explicit generic default type. The `(subscriber_type, active_subscriber_guard)` unique index enforces one active subscription per subscriber.
- Suspending and reactivating a subscriber's units goes through `Contracts\SubscriptionUnitSuspender`, bound by the package that owns the units (`misaf/vendra-reseller` binds `ResellerStoreSuspender`) over the default `Support\NullSubscriptionUnitSuspender`. Keep those operations off `SubscriptionSubscriber` and off the subscriber model.
- `Subscription` provides generic lifecycle behavior only: scopes (`active`, `lapsed`, `expiringWithin`), `isActive()`/`isOnTrial()`/`suspendAt()`, price/currency snapshot columns, trial + grace fields. Reseller-specific orchestration (subscribe/charge/enforce/quota) lives in the host app.
- Generic lifecycle transitions use `CancelSubscriptionAction`, `ExtendSubscriptionAction`, and `ReactivateSubscriptionAction`. Cancellation emits `SubscriptionCancelled` after commit for host reactions. `Subscription::canBeCancelled()`, `canBeReactivated()`, and `canBeExtended()` are the single eligibility rule: the actions enforce them under a row lock and the console hides its buttons with them. Bulk queries reuse `SubscriptionStatus::cancellable()` and the `SubscriptionPayment::open()` scope instead of listing statuses. Reactivation creates a new period through `SubscribeAction`; plan changes and renewals use that same action so charging, locking, and subscriber reactivation remain centralized.
- Plan changes go through `ChangeSubscriptionPlanAction`: upgrades (a higher price per second, or the same price with more units) apply now, keeping a paid running period's `ends_at` and collecting only the prorated difference through `SubscribeAction`'s `endsAt`/`amount` arguments; downgrades are stored in `scheduled_plan_id` and applied by `RenewSubscriptionAction`, which renews on the current plan and fires `ScheduledPlanChangeDropped` when `PlanCoverage::covers()` rejects the scheduled one. A renewal onto a plan the subscriber has outgrown is refused, never waived; `PlanCoverage::renewalBlocked()` reports it ahead of time. `UpdatePlanAction` fires `PlanEntitlementsChanged` when `max_units`, `limits` or `features` change. `PlanCoverage::renewalPlan()` and `scheduledPlanOutgrown()` expose the same choice to panels; `Subscription::onPlanWithFeature()` scopes periods by plan feature. Panels show the outcome with `Support\PlanChangeQuote`, never their own proration math. A change from a paid period to a paid plan in another currency is never prorated: it waits for the period end like a downgrade. `EnforceSubscriptionsAction` renews lapsed `auto_renews` periods before expiring them, and measures grace from the latest `activated()` period so failed renewals cannot postpone suspension. Format money with `Support\MoneyFormatter`.
- Plan prices are net. Tax comes only from the bound `Contracts\BillingProfile` (default `Support\NullBillingProfile`, 0%): `SubscribeAction` stores `net_amount`/`tax_amount`/`tax_rate` and collects the total in `amount`. Compute any pre-charge figure with `Support\TaxedAmount`, never inline percentage math. Invoices are issued only by `IssueSubscriptionInvoiceAction` (idempotent per payment, gapless yearly numbers from `subscription_invoice_sequences`) and snapshot seller, buyer (`SubscriptionSubscriber::billingDetails()`) and amounts; never edit an issued invoice or render it from live settings. `Support\SubscriptionInvoicePdf` renders on demand.
- `SubscribeAction` and `ChangeSubscriptionPlanAction` call `Support\PlanCoverage::assertCovers()` under the subscriber lock, which checks `max_units` and then the bound `Contracts\PlanUsageGuard` (null default `NullPlanUsageGuard`); plan pickers use the non-locking `covers()` to flag outgrown plans, so the package that owns the units can refuse a plan below what the subscriber uses.
- `Plan` owns pricing (`price`/`currency_code`), `trial_days`, `grace_days`, a JSON `features` array (`Plan::allows()`), a JSON `limits` map (`Plan::limit()`, null or a missing key means unlimited), and a `max_units` limit (an opaque cap the app interprets). The keys of both stay opaque strings here; `misaf/vendra-support` names them. Deleting an in-use plan throws `PlanInUseException`.
- `SubscriptionStatus` implements Filament's `HasLabel`/`HasColor` and `SubscriptionPaymentStatus`/`PeriodUnit` implement `HasLabel`, with labels in `vendra-subscription::enums`. Return the enum from a `->badge()` column/entry or pass the enum class to `->options()` instead of translating `status_*`/`period_*` keys in a panel.
- `SubscriptionPayment` is the durable provider-neutral collection record. Persist its provider, amount, currency, immutable idempotency key, provider reference, lifecycle status, attempts, sanitized failure details, and recovery timestamps before contacting a provider. Never treat a pending provider or Vendra transaction as paid.
- Treat `SubscriptionCharge::reference` as a required idempotency key. `SubscriptionCharger::charge()` and `retrieve()` return a typed lifecycle result. Repeated calls with the same reference and financial payload must resolve to the same provider operation without collecting twice; providers must reject reuse for different details.
- Paid subscriptions remain `PendingPayment` until the durable payment is `Paid`. Network I/O, retries, recovery, provider webhooks, and subscriber activation/provisioning live in the host app and must run outside database transactions and row locks.
- Keep `ReportSubscriptionPaymentBacklogCommand` (`vendra-subscription:report-payment-backlog`) read-only: it reports reconciliation, stale-processing, and paid-but-not-activated counts and emits a warning when work exists. `RecoverSubscriptionPaymentsCommand` (`vendra-subscription:recover-payments`) is the separate command that re-drives payments.
- Plan/Subscription implement `Misaf\VendraSupport\Contracts\ShouldLogActivity` (marker only). New plan/subscription columns must be reflected in the root `database/migrations` baseline byte-identically to the package `.stub` (enforced by `FreshDatabaseSchemaTest`, which also forbids `add_/rename_` follow-up migrations); cross-table references use plain indexed columns, no DB foreign keys.
- Keep tests purposeful: cover plan pricing/entitlements and subscription scopes/state transitions — not framework internals or the app's reseller orchestration.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus `not->toUse` for every domain provider (including `Misaf\VendraTenant`, `Misaf\VendraUser`, `Misaf\VendraPermission`) — the engine must stay subscriber-agnostic.

- Subscription and subscription payment statuses are constrained to their persisted domain enums.

=== misaf/vendra-support/core rules ===

## Vendra Support

The `misaf/vendra-support` package owns the shared support layer for every Vendra module — most importantly the **tenant-awareness abstraction** that all other modules derive from.

- Keep shared support code inside `packages/vendra-support` using the `Misaf\VendraSupport` namespace.
- This package owns the tenant contract and defaults: `Contracts\TenantResolver`, the default `NullTenantResolver` binding, `Support\TenantAwareness`, `Traits\BelongsToTenant`, `Scopes\TenantScope` / `TeamScope`, `Support\TenantSchema`, `Concerns\RequiresCurrentTenant`, `Support\TenantSeeders`, the base `Database\Seeders` (`DemoContentSeeder`, `PermissionPolicySeeder`), the base `Console\Commands` (`SeedCommand`, `TenantSeedCommand`), shared `Filament\Concerns`, and shared events/listeners.
- Modules register their seed command class with `TenantSeeders::register(SeedCommand::class, priority: …)`; `Tenancy\Listeners\RunTenantSeeders` runs each command's static `seeders()` directly inside the provisioned tenant (restoring the previous one), never through `Artisan::call`, so every `SeedCommand` is registered console-only with `hasConsoleCommand()`.
- This package also owns optional capability contracts and null defaults, including `TagResolver`, `TagIntegration`, `TagRelationship`, and `SubscriptionCharger` (null default `NullSubscriptionCharger`, `available()` false — a payment provider such as one backed by `misaf/vendra-transaction` binds the real charger). Domain consumers use these without importing the concrete provider package. `SubscriptionCharge::reference` is an idempotency key: repeated identical calls to `charge()` or `retrieve()` must resolve to the same provider operation without collecting twice, and reuse for different details must be rejected. Results use `SubscriptionChargeResult` and `SubscriptionChargeStatus`; a timeout or processing response is never reported as paid.
- `TenantEntitlements` (null default `NullTenantEntitlements`: everything allowed, nothing limited) answers what the plan behind a tenant allows through the `Enums\PlanFeature` flags and the `Enums\PlanLimit` per-store caps; `misaf/vendra-store` binds the real one. Domain packages register how much of a limit a tenant uses with `Tenancy\TenantUsageRegistry` (counters take the tenant explicitly and drop every global scope) check room with `canAdd()` (to disable UI ahead of time) and guard their writes with `assertCanAdd()`/`assertAllows()`, which throw `Exceptions\EntitlementExceededException` with a translated message panels can show as it is. After a successful add they call `recordAdded()` from a `created` hook, so the bound implementation can warn the reseller as usage nears the limit. `Filament\Widgets\PlanUsageWidget`, discovered on the configured panels, shows the current store its usage of every limited `PlanLimit`, says when the store is over one, and hides itself when nothing is limited. `Tenancy\TenantLimitOverages::exceeded()` lists the limits a tenant already uses more of than its plan allows, which only happens after a plan change or lowered limits. `PlanLimit::StaffPerStore` counts a store's users who hold a role; customers hold none.
- `Context\RequestJobContext` is the provider-neutral value object for request, command, and queued-job observability. Keep only shared trace, actor, operation, tenant, and hidden idempotency identifiers as first-class fields; owning domains add visible metadata through its generic bag. Use `add()` for the current context and `scope()` for temporary context so Laravel propagates it to queued jobs.
- This package owns the shared policy authorization concerns: `Authorization\ResolvesPolicyPermissions` plus the composable `Authorization\Authorizes*Abilities` traits (View, Create, Update, Delete, ForceDelete, Restore, Replicate, Reorder). Domain policies compose whole ability traits, implement `permissionEnum()` returning the module's `*PolicyEnum`, and keep hard denies or model-state rules as explicit methods — never adopt a trait whose abilities the resource does not grant.
- Policy permission enums use TitleCase cases named after the ability (`ViewAny`, `ForceDelete`) with kebab-case permission values (`view-any-attribute`); `ResolvesPolicyPermissions` resolves cases by ability name, so case names must match.
- Keep tag relationship metadata framework-level and provider-neutral. `vendra-tagger` supplies the real resolver; consumers must remain functional with `NullTagResolver`.
- Use `HasOptionalTags` as the single implementation of consumer polymorphic tag relations. Each consumer supplies its own stable type and conditionally renders UI through `TagIntegration`.
- **This package owns the provider-neutral tenancy primitives.** It defines the abstraction and binds `NullTenantResolver` by default (tenancy disabled). A tenant provider (e.g. `misaf/vendra-tenant`) overrides the `TenantResolver` binding to enable it.
- Never reference a concrete tenant provider such as `Misaf\VendraTenant` here. Support must build and run with no provider installed; everything derives from the bound `TenantResolver` and `TenantAwareness::enabled()`. There is no `tenant_aware` config toggle.
- `TenantSchema::addTenantColumn` adds `tenant_id` only when tenancy is enabled; `BelongsToTenant` stamps `tenant_id` on `creating` from the current tenant. Domain providers register their tenant-aware tables with `TenantTableRegistry`, allowing a concrete provider to retrofit schemas that were migrated while tenancy was disabled.
- Shared Filament navigation taxonomy lives in `Misaf\VendraSupport\Filament\Navigation\NavigationGroup`. Keep group labels and ordering there; domain packages must not invent app-level group strings.
- Package settings: a package registers its `spatie/laravel-settings` classes and its `database/settings` migration directory with `Settings\RegistersSettings::registerSettings()` from `packageRegistered()`, never by editing the host's `config/settings.php`. The registered class list is what the tenant switch walks to forget resolved settings, so an unregistered class would leak one store's values into the next. A store-level settings page extends `Filament\Pages\SystemSettingsPage` (admin System cluster, saved in a transaction, titled by its navigation label), edits only its own settings class, takes a `NavigationPriority` case in the 7100 System range, and is registered by the package plugin with `$panel->pages()`.
- Boolean active/inactive state uses `Filament\Forms\Components\IsActiveToggle` in schemas and `Filament\Tables\Columns\IsActiveToggleColumn` in tables. Both default to the `active` column, the Bolt on-icon, and the shared `vendra-support::attributes.active` label; pass another name (`IsActiveToggle::make('in_stock')`) and chain `->label()` or `->default()` per resource instead of rebuilding `Toggle` / `ToggleColumn` chains. `IsActiveToggleColumn` refuses the inline update unless the panel user may `update` the record under its policy, so never hand-build a `ToggleColumn` that would skip that check.
- Show and filter that state with `Filament\Infolists\Components\IsActiveEntry`, `Filament\Tables\Filters\QueryBuilder\Constraints\IsActiveConstraint`, and `Filament\Tables\Filters\IsActiveFilter` instead of rebuilding `IconEntry`, `BooleanConstraint`, or `TernaryFilter` chains.
- Default-record flags use `Filament\Forms\Components\IsDefaultToggle`, `Filament\Infolists\Components\IsDefaultEntry`, `Filament\Tables\Columns\IsDefaultIconColumn`, `Filament\Tables\Filters\IsDefaultFilter`, and `Filament\Tables\Filters\QueryBuilder\Constraints\IsDefaultConstraint`, labelled from `vendra-support::attributes.is_default`; primary flags use `Filament\Forms\Components\IsPrimaryToggle` and `Filament\Tables\Columns\IsPrimaryIconColumn`, labelled from `vendra-support::attributes.is_primary`. Add `helperText()` or `visible()` at the call site instead of rebuilding the `Toggle` / `IconEntry` / `IconColumn` / `TernaryFilter` / `BooleanConstraint` chains, and never show these booleans as a badge next to the name.
- Outside a tenant the tenant scope applies nothing; limit a tenantless caller to tenantless rows with `TenantAwareness::constrainToCurrentTenant()`, and a row's siblings with `constrainToTenantOf()`.
- Keep "one active default" rules, one per tenant and one among tenantless rows, in `Observers\Concerns\MaintainsSingleActiveDefault`: an observer uses the trait and adds only its own hooks (see `PlanObserver`'s in-use guard). Never copy the creating/saving/saved/deleted default juggling into a package observer.
- Keep "one flagged row per owner" rules in `Observers\Concerns\MaintainsSingleFlagPerOwner`, whose observer names only `flagColumn()` and `ownerColumn()` (see `AddressObserver`, `PhoneNumberObserver`, `UserProfileObserver`). Use `MaintainsSingleActiveDefault` instead for a tenant-wide default among `active` rows.
- Timestamp and row-number table columns use `Filament\Tables\Columns\CreatedAtColumn`, `UpdatedAtColumn`, `DeletedAtColumn`, and `RowIndexColumn`. The timestamp columns carry the shared label, LTR cell, since-tooltip, and `Y-m-d H:i` format (Jalali when the locale is `fa`); `DeletedAtColumn` also shows `—` while the record is not trashed; `RowIndexColumn` is labelled `#` and sorts by `id`. Chain `->sortable()`, `->badge()`, or `->sortable(['position'])` per table instead of rebuilding the `TextColumn` chains.
- Infolists show timestamps with `Filament\Infolists\Components\CreatedAtEntry`, `UpdatedAtEntry`, and `DateTimeEntry::make('sent_at')->label(...)` for other attributes; do not add a private `dateEntry()` helper. Read-only active columns use `Filament\Tables\Columns\IsActiveIconColumn`, and query builders use `Filament\Tables\Filters\QueryBuilder\Constraints\PositionConstraint`, `NameConstraint`, and `SlugConstraint`.
- Name, slug, and description attributes use `Filament\Forms\Components\SluggableNameInput` (fills `slug` from the name until the slug is edited), `SlugInput`, `DescriptionTextarea`, `Filament\Infolists\Components\NameEntry`, `SlugEntry`, `DescriptionEntry` (`->richContent()` for rich-editor JSON), and `Filament\Tables\Columns\SlugColumn`, all labelled from `vendra-support::attributes.*`. Chain `->uniqueWithinTenant(perLocale: true)` for translatable columns or `->uniqueWithinTenant()` for scalar ones; a resource with extra unique constraints (such as a tag type) calls `->unique()` itself. Length limits, rows, and placeholders stay at the call site.
- Table name and description columns use `Filament\Tables\Columns\NameColumn` and `DescriptionColumn`, and rich-text descriptions use `Filament\Forms\Components\DescriptionRichEditor`; chain `searchable()`, `sortable()`, `state()`, or `live()` per resource instead of rebuilding the chains.
- Store every package resource that declares a `$cluster` under `src/Filament/Clusters/Resources/` with a matching `Filament\Clusters\Resources` namespace. Store resources without a cluster under `src/Filament/Resources/`.
- Keep group priority in this order: Catalog, Sales, Customers, Content, Marketing, Localization, System. Register panel group labels with closures so the request locale is resolved after locale middleware runs.
- Use domain clusters as top-level sidebar items and render their resources as ungrouped, top-positioned sub-navigation tabs so `NavigationPriority` controls the visible order without Filament's grouped-item bucket taking precedence.
- Give every resource one distinct outlined `Heroicon`; navigation group headers remain icon-free.
- Assign every resource a case in `NavigationPriority` and use that case for `$navigationSort`. Keep values globally unique, grouped by domain cluster, and leave gaps for future resources. Update `tests/Feature/AdminNavigationTest.php` whenever adding or moving navigation.
- Give every resource separate singular and plural translation keys in `en`, `de`, and `fa`. Use the singular key for model labels and the plural key for navigation and plural model labels; keep navigation labels at 24 characters or fewer.
- Keep package plugin navigation-group overrides working, but default them to a `vendra-support::navigation.groups.*` key. Resolve breadcrumbs to the package label, not the broad group label.
- Browser-check the sidebar in a non-default locale after navigation changes. Do not register a navigation entry until its destination renders successfully.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraSupport')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.
- Keep Support provider-neutral: shared contracts, null defaults, integration helpers, tenancy primitives, and reusable UI belong here. Concrete Attribute, Currency, and Tag adapters belong to their provider packages. Support must not require, suggest, or reference another first-party package. The former `Misaf\VendraSupport\Capabilities\EloquentAttributeResolver`, `EloquentCurrencyResolver`, and `EloquentTagResolver` names have moved to `Misaf\VendraAttribute\Support`, `Misaf\VendraCurrency\Support`, and `Misaf\VendraTagger\Support`, respectively; update imports directly, with no compatibility aliases.

- `Capabilities\IntegrationExceptions` reports unexpected capability failures through Laravel while preserving fallback results. Missing integration tables remain quiet; do not suppress connection failures, invalid columns, or programming errors. The host isolated-consumer tests boot required packages in fresh processes without optional provider classes or package metadata.

- `Contracts\StockRestorer` is the provider-neutral stock restoration boundary: `sellableType()` supplies the supported morph alias and `restore()` accepts quantities keyed by sellable ID. `Capabilities\NullStockRestorer` returns no alias and throws on restoration. Stock restoration is correctness-critical; callers must preserve their transaction when no provider is available rather than silently clearing deducted stock.

- Use `BooleanToggle` for editable form fields, `BooleanToggleColumn` for inline editing, and `BooleanIconEntry` or `BooleanIconColumn` to display boolean values. Keep resource-specific validation, permissions, and state updates on the consuming component.
- Use `BackedEnumColumns` for forward migrations that constrain an existing status column to its backed enum. The migration checks existing values before changing the schema.

=== misaf/vendra-tagger/core rules ===

## Vendra Tagger

The `misaf/vendra-tagger` package owns tagging and taxonomy and the Filament admin UI for tags.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep tagger domain code inside `packages/vendra-tagger` using the `Misaf\VendraTagger` namespace.
- Use this package for the `Tagger` model, final tag schema, factory, permission policy, Filament resource, translations, config, and package bootstrapping.
- Extend `Spatie\Tags\Tag`, preserve translated `name` and `slug` values, generate missing slugs from names, and preserve explicitly supplied slugs.
- Pin sortable behavior to `position`; the package's create migration defines it directly, so never rely on Spatie's upstream `order_column` default.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep the cluster-assigned Filament resource under `src/Filament/Clusters/Resources`, delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep `TaggerResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Tags`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Keep translated names and slugs unique per tenant and tag type; do not make the `type` field unique.
- Register the resource through `TaggerPlugin`, default it to the configured `admin` panel and shared Content navigation group, and keep host overrides working.
- Keep `config/vendra-tagger.php` cache-safe and do not add closures or a tenant toggle. Consumer applications must configure `tags.tag_model` as `Misaf\VendraTagger\Models\Tagger`.
- Bind the support-layer `TagResolver` to the Vendra `Tagger` model and Spatie pivot configuration. This is the only cross-package integration point; never import or require `misaf/vendra-product` from Tagger.
- Product integrations use the reserved `product` tag type and are enabled by capability detection in Product, not Product-specific code here.
- Other consumers reserve their own types (`user`, `blog`, and `affiliate`) and enable UI through Support capability detection. Keep all consumer-specific code out of Tagger.
- Consumer tag UI uses `Filament\Forms\Components\ModelTagsInput`, `Filament\Infolists\Components\ModelTagsEntry`, and `Filament\Tables\Columns\ModelTagsColumn` from this package (default name `tags`, shared `vendra-tagger::attributes.tags` label). Consumers still chain their own `->type(Model::TAG_TYPE)` and keep rendering them only when `TagIntegration::isAvailable()`.
- Attribute and FAQ likewise own their `attribute` and `faq` types and conditional UI; Tagger remains unaware of those domain packages.
- Publish only this package's final tag create migration. It owns optional tenant ownership, the `position` column and its ordering index, and the taggable pivot.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, the model/factory contract, sortable position, custom slug preservation, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraTagger')->not->toUse('Misaf\VendraTenant')`.
- Own the concrete `Misaf\VendraTagger\Support\EloquentTagResolver` adapter here and bind it to Support's `TagResolver` contract. Keep `TagRelationship` and null defaults in Support. Tag consumers and their tests use the contract and relationship metadata without importing the concrete adapter.

=== misaf/vendra-tenant/core rules ===

## Vendra Tenant

The `misaf/vendra-tenant` package is the **generic multi-tenancy engine**. Installing it makes the application tenant-aware by binding a real `TenantResolver` over the support layer's default null resolver. Tenant is a technical role: this package owns the mechanism and never the business model that plays it — Vendra configures a `Store`, another application would configure a `Company` or `Workspace`.

- Keep tenancy-engine code inside `packages/vendra-tenant` using the `Misaf\VendraTenant` namespace.
- **Tenant is a technical role, not a business entity.** This package owns no concrete tenant model. Keep Store, Reseller, Console and Subscription types out of source, config defaults and tests. It owns `Contracts\TenantContract` (what a tenant model must be), `Contracts\HostTenantFinder` (the port that turns a host into a tenant), `Concerns\IsTenantModel`, `Support\ConfiguredTenantResolver` (binds `Misaf\VendraSupport\Contracts\TenantResolver`), `Support\NullHostTenantFinder`, the switch tasks (`SwitchAppTask`, `SwitchMailTask`), `Jobs\CacheTenantRoutesJob`, `Actions\EnableTenancyAction`, `Http\Middleware\EnsureAdminDomain`, and `TenantServiceProvider`. It is built on Spatie multitenancy.
- **Never name a business model here.** No `use Misaf\VendraStore\…`, no `Store`, no `Reseller`, no ecommerce vocabulary — not in source, config defaults, or tests. `tests/ArchTest.php` and `tests/Unit`/`Feature` assert it, and the suite uses a `Workspace` fixture with a `workspace_id` foreign key.
- `TenantContract::getTenantLocale()`/`getTenantTimezone()` are how a tenant states its own language and clock; `SwitchAppTask` applies them while it is current, falling back to the fleet defaults when the tenant returns null. `Concerns\IsTenantModel` reads the `locale`/`timezone` attributes and returns null when the model has no such column — do not drop that existence check, or a tenant model without them throws under `preventAccessingMissingAttributes()`.
- Everything business-shaped is configuration: `vendra-tenant.model` (the class implementing `TenantContract`) and `vendra-tenant.foreign_key` (the column tenant-scoped tables carry). Read them through `TenantSchema::column()` or the resolver — never hard-code `tenant_id`. The owner relation stays `tenant()`; a business-named alias would have to live in Eloquent's process-wide relation resolvers, registered at model-boot time, so a model's API would depend on whichever config was loaded when its class first booted.
- In Vendra the configured model is `Misaf\VendraStore\Models\Store` and the foreign key stays the neutral `tenant_id`, so reusable domain packages work under any tenant model. Only Store-owned records (`store_domains`, `storefront_deployments`) use `store_id`, and they belong to `misaf/vendra-store`.
- `Jobs\CacheTenantRoutesJob` regenerates one tenant's route cache off the request lifecycle. It implements Spatie's `NotTenantAware` (it targets its tenant via `--tenant` and may be dispatched with no current tenant, e.g. from a console panel) — keep any queued job that runs across tenants `NotTenantAware`, or Spatie throws `CurrentTenantCouldNotBeDeterminedInTenantAwareJob`.
- Business availability ("may this tenant serve requests?") belongs to the concrete model, not here. `ConfiguredTenantResolver` uses an `accessible` scope when the configured model defines one and lists every tenant when it does not.
- Host resolution is a port. `EnsureAdminDomain` and the `GET /caddy/domain-check` endpoint resolve `HostTenantFinder` from the container; the application binds the adapter (Vendra binds `StoreDomainFinder` from `misaf/vendra-store`). Bind defaults with `bindIf` so provider order cannot beat the real adapter.
- The named `GET /caddy/domain-check` endpoint is only for Caddy on-demand TLS authorization. Keep it loopback-only, validate the hostname, and authorize only hosts the bound finder resolves.
- Queued notifications and jobs dispatched from host-level console or reseller flows have no current tenant. Make them implement Spatie's `NotTenantAware`; otherwise multitenancy may delete them before handling even while Horizon reports them as completed.
- No other module may depend on `misaf/vendra-tenant` except the package that supplies the concrete tenant model (`misaf/vendra-store`) and the panels above it. All other domain and API modules consume tenancy only through `misaf/vendra-support` (`TenantResolver`, `TenantAwareness`, `BelongsToTenant`). Do not create reverse dependencies.
- This applies to test suites too: module tests must not import `Misaf\VendraTenant` or declare a `misaf/vendra-tenant` dev dependency — they use the `misaf/vendra-testing` tenancy helpers (`makeCurrentTestTenant()`, `createTestTenant()`, `switchToTestTenant()`, …). The root `tests/Feature/PackageManifestConsistencyTest.php` guard enforces it.
- Keep `ConfiguredTenantResolver` a faithful implementation of the support `TenantResolver` contract; when the contract changes, update this resolver, `NullTenantResolver`, and the `mock(TenantResolver::class)` setups in language, currency, blog and newsletter together.
- `vendra-tenant:enable {tenant}` is the explicit installation-order recovery path. It consumes the support `TenantTableRegistry`, adds the configured foreign key and its index, backfills unscoped records to the selected tenant, and is safe to rerun.
- Keep per-tenant route caches because tenant route sets may diverge. Generate them with `php artisan tenants:artisan route:cache` and do not replace Spatie's `SwitchRouteCacheTask` with a project-specific subclass. Tests should remove only this task from `multitenancy.switch_tenant_tasks` instead of requiring generated cache files.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets, plus the rules asserting this engine does not use `Misaf\VendraStore`, `Misaf\VendraReseller`, `Misaf\VendraConsole`, or `Misaf\VendraSubscription`.

=== misaf/vendra-testing/core rules ===

## Vendra Testing

The `misaf/vendra-testing` package provides shared Pest testing utilities reused across Vendra module test suites.

- Keep shared testing code inside `packages/vendra-testing` using the `Misaf\VendraTesting` namespace.
- This package owns reusable test helpers such as custom `Expectations` (e.g. sorted translation-key expectations) and `TranslationParity` helpers.
- This package also owns the provider-agnostic test helpers in `src/Helpers.php` (files-autoloaded): `testTenantModel()`, `createTestTenant()`, `makeCurrentTestTenant()`, `switchToTestTenant()`, `currentTestTenant()`, `forgetCurrentTestTenant()` resolve tenancy through the `misaf/vendra-support` contracts (`TenantResolver`, `TenantAwareness`), and `testUserModel()` / `createTestUser()` resolve the user model from `auth.providers.users.model`. They no-op (returning null) when tenancy is disabled.
- `makeCurrentTestTenantWithFeatures()` establishes deterministic Pennant state, and `setUpFilamentAdminTestContext()` boots a configured admin panel, user, role, tenant, resources, and feature set without importing a concrete permission package.
- `toSortByEverySortableColumn()` verifies every sortable Livewire table column in ascending order and, by default, descending order.
- **Module test suites must use these helpers instead of importing `Misaf\VendraTenant`.** Only `vendra-tenant` tests may import the concrete provider; the root `tests/Feature/PackageManifestConsistencyTest.php` guard enforces this.
- Keep helpers generic and module-agnostic: no single module's domain models, and no concrete tenant provider (`Misaf\VendraTenant`) references. `misaf/vendra-support` is the one sanctioned dependency — everything derives from its contracts. Utilities must work whether or not a tenant provider is installed.
- Keep expectation and helper signatures stable — they are consumed by many module test suites; changing them ripples widely.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraTesting')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-transaction/core rules ===

## Vendra Transaction

The `misaf/vendra-transaction` package owns the wallet/ledger financial domain: per-user, per-currency `Wallet` balances, immutable `LedgerEntry` records, gateway-labelled `Transaction` lifecycles driven by a Spatie model-states machine, plus fees, metadata, limits, and the Filament admin UI for transactions, gateways, and wallets.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep transaction domain code inside `packages/vendra-transaction` using the `Misaf\VendraTransaction` namespace.
- The ledger is the single source of balance truth: wallet `balance` is a cache written only under a row lock, by `Actions\PostLedgerEntryAction` or `Actions\RepairWalletBalanceAction`, every movement is an immutable `LedgerEntry` with a `balance_after` snapshot, and `vendra-transaction:verify-balances` recomputes and, with `--repair`, fixes drift through `RepairWalletBalanceAction`. Never update `wallets.balance` or ledger rows directly.
- Transaction lifecycle is a Spatie model-states machine under `States\` (`Pending → Processing → Review → Approved/Declined/Failed`). Settlement into the ledger happens exactly once, inside `ApproveTransactionTransition`, atomically with the status write. Every terminal transition has its own class (`Approve`, `Decline`, `FailTransactionTransition`) that locks the row and dispatches the matching event, so even a direct model call from a stale copy cannot overwrite a newer status. Change status only through `approve()`, `decline()`, `fail()`, `markProcessing()`, `markReview()` — never by writing the column. Outside tests, approve, decline, and fail through `ApproveTransactionAction`, `DeclineTransactionAction`, and `FailTransactionAction`, which re-read the transaction under a row lock so a stale copy cannot overwrite a status another request just changed; Filament and other packages (affiliate payouts, the reseller subscription charger) all go through them.
- `transactions.amount` is always the absolute value in the wallet currency's minor units; the ledger sign derives from `TransactionTypeEnum::ledgerSign()`. Transfers store a `counterparty_wallet_id` and settle as two entries; fees settle as their own negative entry.
- Stay decoupled from concrete user and currency modules: resolve the user model through `Support\TransactionUsers::model()` (`auth.providers.users.model`) and currency defaults/options through Support's `CurrencyIntegration`. Wallets persist a scalar `currency_code`; never import `Misaf\VendraUser` or `Misaf\VendraCurrency`. A host may install `misaf/vendra-currency` as the optional managed currency provider.
- Gateways are admin-managed labels only (translatable `name`/`description`, scalar `slug`, media logo, sortable). Payment processing logic does not belong in this module. Resolve gateways by scalar slug via `TransactionGatewayRegistry`; the internal gateway slug is `TransactionGatewayRegistry::INTERNAL_GATEWAY_SLUG`. Wallets come from `WalletResolver`, and a wallet's limit from `$wallet->limitFor()`.
- Keep cluster resources ungrouped and assign `$navigationSort` from the shared `NavigationPriority` cases; never hardcode numeric resource sort values.
- Tenant awareness derives purely from the bound `TenantResolver` in `misaf/vendra-support`; never reference `Misaf\VendraTenant`. Let `BelongsToTenant` assign `tenant_id`. A null tenant id on gateways, wallets and transactions is the platform ledger (tenantless reseller billing, seeded gateway from `PlatformGatewaySeeder`); outside a tenant `TransactionGatewayRegistry` resolves only those tenantless gateways, and the tables stay out of `TenantTableRegistry`.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`; keep translation keys sorted and in parity across locales, and navigation labels at 24 characters or fewer.
- Use nullable `transactions.idempotency_key` for retry-safe creation. `CreateTransactionAction::execute()` must return the original transaction for an identical key and financial payload, and reject reuse for different details. Keep it in the consolidated create migration and its package stub; do not add a follow-up alteration migration.
- Keep tests purposeful: ledger integrity, state transitions, limits, service contracts, policy coverage, translation parity, and user-visible Filament behavior.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraTransaction')->not->toUse('Misaf\VendraTenant')` and `->not->toUse('Misaf\VendraUser')`.

=== misaf/vendra-user/core rules ===

## Vendra User

The `misaf/vendra-user` package owns user management, authentication, media handling, and multi-tenant membership and the Filament admin UI for users. Optional OAuth social login lives in the separate `misaf/vendra-socialite` add-on and must not be re-coupled here.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep user domain code inside `packages/vendra-user` using the `Misaf\VendraUser` namespace.
- **Concrete User dependency policy.** Like `misaf/vendra-support`, this package is foundational infrastructure: modules whose domain is inherently about users (affiliate, permission, socialite, subscription, user-profile) may declare `misaf/vendra-user` in Composer `require` and import `Misaf\VendraUser\Models\User` directly — do not force a resolver abstraction on them. Peripheral or log-style modules (e.g. developer-logins, activity/audit logging) must instead resolve the authenticatable model through `auth.providers.users.model` (see `Misaf\VendraTransaction\Support\TransactionUsers::model()` for the pattern), must not import `Misaf\VendraUser`, and should enforce that with an `arch()->expect(...)->not->toUse('Misaf\VendraUser')` test. Every module that imports the concrete `User` must declare `misaf/vendra-user` in its own `composer.json` — never rely on a transitive install.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via the bound `TenantResolver`; consume it through `Misaf\VendraSupport\Tenancy\TenantAwareness` and `BelongsToTenant`, not a `tenant_aware` config toggle.
- The `User` model implements Filament tenant membership (`HasTenants`, `teams()` / `tenants()`) while resolving the tenant model through `BelongsToTenant` from `misaf/vendra-support`. Keep the module independent of concrete providers and never reference `Misaf\VendraTenant`.
- `User` is the single canonical identity for tenant and tenantless users alike: a null `tenant_id` marks a tenantless identity (console user, reseller user). Tenantless guards (`console`, `reseller`) resolve it through their own providers, `console` and `reseller`, both on the `tenantless-eloquent` driver (`Auth\TenantlessUserProvider`, `tenant_id IS NULL` on every lookup); the `web` guard keeps the plain `users` provider. Reset tokens are keyed by email alone, so every scope keeps its own token store: `console` resets write `console_password_reset_tokens`, `reseller` resets write `reseller_password_reset_tokens`, `users` resets write `password_reset_tokens`. Look one up with the `User::query()->tenantless()` scope, which drops the tenant and team scopes and keeps `tenant_id` null — never hand-build a `withoutGlobalScopes([TenantScope::class, TeamScope::class])` chain in a command or action. Find a user by email, username or both with the `identifiedBy($email, $username)` scope, which requires every given identifier to match and throws without one. Non-admin panel access is delegated to `Support\PanelAccessRegistry` resolvers registered by the owning packages — never add console/reseller table knowledge here.
- Storefront sessions use expiring Sanctum credentials issued by the host for verified, active users with no staff roles in the current tenant. The host scopes those credentials to explicit storefront endpoints. Password changes, email changes and tenant-account disabling revoke storefront credentials in the same transaction. The token table derives ownership through its User morph, so it stays out of TenantTableRegistry.
- Tenant administrator membership changes go through `AddTenantAdministratorAction`, `PromoteTenantAdministratorAction`, `DemoteTenantAdministratorAction`, `RemoveTenantAdministratorAction`, and `SetUserAccountEnabledAction`. Keep the tenant lock and final-enabled-administrator invariant centralized in `Support\TenantAdministratorGuard`; credential changes use `UpdateUserEmailAction` and `UpdateUserPasswordAction`.
- Admin user resource deletion uses `DeleteUserAction`; role removal uses guarded demotion inside the page save transaction. Count enabled administrator role holders even without a membership pivot. Bulk deletion preserves one administrator and reports the refusal; blocked role edits roll back all changes.
- Staff are a store's users who hold a role, reported as `PlanLimit::StaffPerStore` usage. `AddTenantAdministratorAction`, `PromoteTenantAdministratorAction` and the user pages' role assignment (`Pages\Concerns\EnforcesStaffLimit`) check the limit, and `UserForm` disables the roles field at the limit for users who are not staff yet; customers hold no role and never count.
- Two-factor authentication is Filament's authenticator-app provider: `User` implements `HasAppAuthentication` and `HasAppAuthenticationRecovery` through Filament's `InteractsWithAppAuthentication*` traits, which cast `app_authentication_secret` and `app_authentication_recovery_codes` encrypted and hide them. A panel opts in with `->multiFactorAuthentication(AppAuthentication::make()->recoverable())`; the admin panel registers no provider and never challenges. Removing a lost authenticator goes through `ResetUserAppAuthenticationAction`, never a hand-written column update; tests create a user who already has one with `UserFactory::withAppAuthentication()`.
- Validate credentials in forms and commands through `Support\UserRules` (`username()`, `email()`, `password()`, `unique($column, $tenantId, $ignoreUserId)`, `exists($column, $tenantId)`). Username length constants drive form inputs; `password()` delegates strength to the application `Password::default()` policy, and `Support\PasswordGenerator::generate()` reads that same policy so a generated credential always passes it — never hand-roll `Str::password()` for a user password. Keep required/optional, confirmation, and scoped uniqueness at the caller, never a hand-built `Rule::unique(User::class, …)` or `Rule::exists(User::class, …)`. Soft-deleted users release their values, matching the `users_active_username_unique` and `users_active_email_unique` indexes.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep `UserResource` in `CustomersCluster`, ungrouped and ordered through `NavigationPriority`; optional user-domain resources such as User Profile use the same cluster with their own priority.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraUser')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

=== misaf/vendra-user-profile/core rules ===

## Vendra User Profile

The `misaf/vendra-user-profile` package owns per-user profiles attached to the user module and the Filament admin UI for user profiles.

- Keep user-profile domain code inside `packages/vendra-user-profile` using the `Misaf\VendraUserProfile` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Registers `profiles` / `userProfiles` on the `User` model via `User::resolveRelationUsing(...)` in the service provider; do not hard-code the relation on the `User` class.
- Keep optional profile domains in separate providers. `vendra-address`, `vendra-phone`, `vendra-document`, and `vendra-verification` depend one-way on this package and register dynamic relations plus Filament relation managers through `Support\UserProfileRelationManagers`; this package must never import those providers.
- Keep Pennant configuration flat with `features_enabled`, `features_discover`, and `module_enabled`; do not restore nested `features.*` keys. The installed module defaults to enabled so its resource appears with Users, while explicit environment overrides may disable it. Gate access through `Features\ModuleEnabled`; its `before()` hook rejects invalid tenant scopes and applies the global switches before stored values are considered.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Each user has exactly one default profile (`is_default`), kept by the synchronous `Observers\UserProfileObserver`, which uses vendra-support's `MaintainsSingleFlagPerOwner`; the `default_user_guard` unique index backs it in the database.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Register tenant-aware tables with `TenantTableRegistry`. If this package was migrated before a tenant provider was installed, use `php artisan vendra-tenant:enable {tenant}` to add and backfill `tenant_id` explicitly.
- Keep the cluster-assigned Filament resource under `src/Filament/Clusters/Resources`, delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Keep `UserProfileResource::getRelations()` provider-neutral by resolving `UserProfileRelationManagers`; never hardcode an optional provider relation manager.
- Keep `UserProfileResource` inside `CustomersCluster`, ungrouped and immediately after Users through `NavigationPriority::UserProfiles`.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraUserProfile')->not->toUse('Misaf\VendraTenant')`.

=== misaf/vendra-verification/core rules ===

## Vendra Verification

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.

- Keep verification ownership in `misaf/vendra-verification`; never add verification provider fields to User Profile.
- Register `verifications` dynamically and contribute UI through `UserProfileRelationManagers`.
- Keep `VerificationPolicy`, `VerificationPolicyEnum`, and `PermissionPolicySeeder` aligned so Filament strict authorization remains valid.
- Keep type, provider, and status workflows provider-neutral. Use ISO country and JSON metadata for jurisdiction/provider-specific data.
- Verification fields are scalar and non-translatable unless explicitly declared in `$translatable`.
- Never import Address, Phone, or Document providers; cross-provider orchestration belongs in the host application.

=== misaf/vendra-wishlist/core rules ===

## Vendra Wishlist

The `misaf/vendra-wishlist` package owns saved product selections — wishlists and their items — and the Filament administration UI for inspecting them.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Store rules a store administrator may change (the name of the default list) live in `Settings\WishlistSettings` (group `wishlist`, tenant repository), registered with `RegistersSettings` in the service provider and seeded as the platform default by `database/settings`. `Filament\Pages\ManageWishlistSettings` edits them in the admin System cluster; read them with `resolve(WishlistSettings::class)`, never from config. The class implements `ShouldLogActivity`, so each change is logged with its old and new values.

- Keep wishlist domain code inside `packages/vendra-wishlist` using the `Misaf\VendraWishlist` namespace.
- `Wishlist` owns its opaque token, optional polymorphic owner, name, default flag, and items. `WishlistItem` stores the saved sellable and optional selection metadata.
- A customer-entered list name is user data, not a translated string: keep `name` a scalar column and out of `$translatable`.
- Reference products, variants, and other saved records only through the `sellable` polymorphic relationship. Never copy catalog ownership, pricing, stock, names, or product-specific classes into this module.
- Keep the package free of cart, order, checkout, pricing, and stock concerns. A wishlist reserves nothing and prices nothing; carts belong to `misaf/vendra-cart` and orders to `misaf/vendra-order`.
- Resolve the list a heart button writes to through `Wishlist::firstOrCreateDefaultFor()` so callers never have to invent one, and keep exactly one default list per owner. The `wishlists_default_owner_unique` index on the virtual `default_list_guard` column enforces that, so concurrent first saves resolve to the same list.
- Keep saving idempotent: `AddWishlistItemAction` takes a row lock so two taps racing each other cannot both insert past the unique index, and removing something that was never saved is not an error.
- Preserve the unique identity of `wishlist_id`, `sellable_type`, and `sellable_id`.
- Derive tenant awareness through `misaf/vendra-support`. Apply `BelongsToTenant` to `Wishlist`; items inherit tenant isolation through their parent list. Never assign `tenant_id` directly or add a `tenant_aware` config toggle.
- Keep `WishlistResource` in the shared `CustomersCluster` under `src/Filament/Clusters/Resources`, with forms in `Schemas`, tables in `Tables`, and items managed through the relation manager.
- Keep `WishlistResource` ungrouped and assign `$navigationSort` from `NavigationPriority::Wishlists`; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Keep administration read-and-delete only: never create or edit a customer's list on their behalf.
- Display resolved owner records through a human-readable label (`username`, `name`, or `email`) and eager-load the polymorphic owner instead of exposing raw morph type and ID columns.
- Use `WishlistPolicyEnum` and `WishlistItemPolicyEnum` as permission sources, and update `PermissionPolicySeeder` when abilities change.
- Update English, German, and Persian translation files together and keep their keys in parity.
- Add focused Pest coverage for idempotent saving, default-list resolution, migration constraints, policies, and Filament registration.
- Keep architecture expectations enforcing that `Misaf\VendraWishlist` does not use `Misaf\VendraTenant` or `Misaf\VendraProduct`.

=== misaf/vendra-wishlist-api/core rules ===

## Vendra Wishlist API

The `misaf/vendra-wishlist-api` package owns API Platform resources (`ApiResource` DTOs), state providers and processors, and service-provider wiring for `misaf/vendra-wishlist`.

- Keep wishlist API code inside `packages/vendra-wishlist-api` using the `Misaf\VendraWishlistApi` namespace.
- Keep wishlist models, migrations, factories, policies, seeders, actions, and Filament UI in `misaf/vendra-wishlist`; this package only serializes and routes them.
- Expose `/customers/wishlists` read-only and `/customers/saved-items` for saving and forgetting.
- Keep every operation authenticated with `middleware: 'auth:sanctum'`; scope reads to the caller in `WishlistLinksHandler` and enforce `CustomerWishlistPolicy`.
- Resolve the target list through `Wishlist::firstOrCreateDefaultFor()` rather than accepting a list identifier: a heart button has no list to pick.
- Answer a save with the whole list so the storefront can re-render every heart in one round trip.
- Verify the saved sellable against the catalog before writing; reject an unknown identifier with a validation error rather than storing a dangling reference.
- Answer `404` for a saved item belonging to another customer, so an identifier reveals nothing about somebody else's list.
- Keep the wishlist owner morph columns private (`ownerType`, `ownerId`); do not serialize raw `owner_type` or `owner_id`.
- Give input DTOs with multi-word properties an explicit `#[SerializedName]`: the configured name converter otherwise maps camelCase wire names onto snake_case PHP properties and silently drops them.
- Do the Eloquent querying, hydration, and pagination in the state provider, not the DTO.
- Rely on the wishlist models' support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep user-facing processor errors in `vendra-wishlist-api::messages` and update `en`, `de`, and `fa` together.
- Keep Pest architecture tests and focused resource/state-provider/policy tests current.

=== misaf/vendra-developer-logins/core rules ===

## Vendra Developer Logins

The `misaf/vendra-developer-logins` package provides local-only login shortcuts for configured Vendra Filament panels.

- Keep developer-login code inside `packages/vendra-developer-logins` using the `Misaf\VendraDeveloperLogins` namespace.
- Treat local-environment gating as a security boundary. The plugin must stay disabled outside `local`, when configuration disables it, or when no eligible users exist.
- Resolve eligible users through the configured role and authentication guard. Do not broaden the query to arbitrary users or bypass Spatie Permission role scoping.
- Read the credential and label columns from configuration, discard blank or non-string values, and never log or persist credentials.
- Register the plugin only on panels allowed by `ResolvesConfiguredPanels`; preserve host panel overrides.
- Keep the package UI-only and tenant-provider agnostic. Never reference `Misaf\VendraTenant`.
- Stay decoupled from any concrete user module: resolve the authenticatable model through `Support\DeveloperLoginsUsers::model()` (`auth.providers.users.model`) and never import `Misaf\VendraUser` in `src/`. Tests may use the concrete user via the `require-dev` dependency; enforce the source constraint with `arch()->expect('Misaf\VendraDeveloperLogins')->not->toUse('Misaf\VendraUser')`.
- Cover environment gating, role/guard selection, configured columns, empty datasets, panel registration, and architecture constraints with Pest.

</laravel-boost-guidelines>
