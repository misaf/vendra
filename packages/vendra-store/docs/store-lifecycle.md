# Store lifecycle and storefront provisioning

## Store as tenant

Set these entries in the published `config/vendra-tenant.php`.

```php
'model' => Misaf\VendraStore\Models\Store::class,
'foreign_key' => 'tenant_id',
```

The foreign key stays the neutral `tenant_id` on purpose: reusable domain
packages (`products`, `blog_posts`, `roles`) are owned through that one column
and keep working under any tenant model. `$product->tenant` resolves to a Store
because a Store is what plays the tenant role. Only records describing the Store
itself — `store_domains`, `storefront_deployments` — name it outright with
`store_id`, and those are owned here.

### Store status

A store's condition is spread over three columns, each written by a different
concern: `provisioning_status` by the provisioner, `active` by an administrator, and
`billing_suspended_at` by subscription enforcement. `Store::status()` derives the
status an administrator sees — `StoreStatus::Pending`, `Provisioning`, `Active`,
`Suspended` or `Failed` — and `Store::query()->withStatus(...)` (or `withAnyStatus([...])` for several) is that same rule
expressed as SQL. It is derived rather than stored, so no fourth column can drift
out of step with the three that own it. `withDeploymentStatus(...)` filters by the
storefront deployment's status, and `needingAttention()` matches the statuses
`StoreStatusCounts::NEEDING_ATTENTION` counts plus stores whose deployment failed.
`ownedBy($reseller)` matches a reseller's stores, and nothing when the reseller is
null, since a null `reseller_id` marks a console-owned store. `billingSuspended()`
matches stores suspended for billing, whatever their other columns say.

Each writer goes through an action that also aligns the storefront's desired state
through `AlignStorefrontWithStoreAction`: `SuspendStoreAction` and
`ReactivateStoreAction` for `active`, and `SuspendStoreForBillingAction` and
`ReactivateStoreForBillingAction` for `billing_suspended_at`.

`StoreStatus`, `StorefrontDeploymentStatus` and `StorefrontDesiredState` implement
Filament's `HasLabel` and `HasColor`, with labels in `vendra-store::enums`, so a
`->badge()` column or entry that returns the enum is translated and colored without
`formatStateUsing()`, and `SelectFilter::options(StoreStatus::class)` lists them.

A store also carries its own `locale`, `currency`, `timezone`, and a free-form
`metadata` bag. Locale and timezone reach the tenancy engine through
`TenantContract`, so a store keeps its own language and clock while it is
current; leaving them null means "follow the platform". Store *settings* are the
tenant-scoped `spatie/laravel-settings` rows, not a column here.

Not every setting belongs to a store. `Settings\StoreCreationSettings` (group
`store_creation`, `global` repository) says whether the platform is creating
stores at all, and both store-creating panels read its `open` flag. It lives here rather than in the console because
`misaf/vendra-reseller` must honour the same rule and sits below the console.

## Configuration

[`config/vendra-store.php`](../config/vendra-store.php) contains the storefront settings. Runtime drivers,
endpoints, API negotiation, TLS, and timeouts belong to
`misaf/laravel-docker-engine` and its `config/container.php`.
Storefront container images are records in
`storefront_images`, managed by the console. Each deployment references the
selected record, so different stores run different approved builds.

```dotenv
STOREFRONT_NETWORK=traefik-public
STOREFRONT_NAME_PREFIX=vendra-storefront-
STOREFRONT_PORT=3000
STOREFRONT_HEALTH_PATH=/api/health
STOREFRONT_HEALTH_TIMEOUT=120
STOREFRONT_PULL=true
STOREFRONT_CPUS=0.5
STOREFRONT_MEMORY_MB=512
STOREFRONT_MEMORY_RESERVATION_MB=0
STOREFRONT_PIDS_LIMIT=512
STOREFRONT_BASE_DOMAIN=
STOREFRONT_API_URL=
STOREFRONT_CERT_RESOLVER=
```

The provisioner sets `VF_API_BASE` for Design System images from
`STOREFRONT_API_URL`, dropping a trailing `/api` and preserving any deployment
path. With only a base domain configured, it uses
`https://api.<STOREFRONT_BASE_DOMAIN>`. `VF_ORIGIN` is the canonical HTTPS
origin of the deployment. The Design System sends it to the API for tenant
resolution. Choose a build that
serves the configured health path. Design System builds before commit
[`a2d88e58`](https://github.com/misaf/vendra-design-system/commit/a2d88e58)
do not serve the default `/api/health` path.

The provisioner also sets `VF_STOREFRONT_PROFILE` from the deployment's saved
public settings. It carries the localized name, locality and country, contact
details, opening hours, map query, and social channels. Use a Design System
build that reads this variable. Settings take effect when the storefront
container is replaced. Clearing a public field removes it from the storefront.

For private API TLS, set `STOREFRONT_CERTIFICATES_PATH` to an absolute
directory on the container runtime host and `STOREFRONT_CA_FILE` to the public
PEM CA bundle's filename. The `/certs/<filename>` form also works. The selected
file is mounted read-only and assigned to `NODE_EXTRA_CA_CERTS`. For a bundle
already supplied by an image, set `STOREFRONT_CA_FILE` to its absolute
in-container path and leave the directory unset. With the settings in place,
select a compatible Design System image and redeploy existing storefronts to
apply the environment and mount.

To verify a Design System build, make its image available to a local Docker
daemon, then run the integration test from the monorepo root:

```sh
STOREFRONT_TEST_IMAGE=vendra-design-system:local \
  vendor/bin/pest packages/vendra-store/tests/Feature/DesignSystemStorefrontIntegrationTest.php
```

Set `STOREFRONT_TEST_DOCKER_HOST` if the daemon uses a socket other than
`unix:///var/run/docker.sock`. The test uses OpenSSL to create temporary TLS
material and exercises initial provisioning and redeployment on an isolated
Docker network.

Every storefront in the fleet is capped, because one busy storefront on a shared
host is how the rest of them get slow. `0` or an empty value lifts that cap,
which is what a single-store box wants. The caps are applied through the Engine's
own `HostConfig` keys — `NanoCpus`, `Memory`, `MemoryReservation`, `PidsLimit` —
so Docker and Podman's compatibility socket read them identically, and a redeploy
or a reconciliation pass picks up a changed cap when it recreates the container.

`STOREFRONT_PIDS_LIMIT` bounds processes *and* threads. Memory and CPU caps do
nothing against a runaway that keeps forking, so this is the one that keeps the
host's `pid_max` out of reach; 512 leaves a Next.js server, which holds a few
dozen, plenty of room.

The platform does not create the network. The network, the reverse proxy, and
the TLS material belong to whoever runs the estate; deployment fails with a
pointed error when the network is absent rather than inventing one the proxy is
not attached to.

Every infrastructure setting is read through the injected
`Support\StorefrontSettings` value object. It is bound with
`bind()`, so a configuration change is picked up on the next resolve.

## Usage

### Provisioning a store

```php
use Misaf\VendraStore\Actions\ProvisionStoreAction;

['tenant' => $tenant, 'user' => $user, 'password' => $password] = app(ProvisionStoreAction::class)
    ->execute(
        data: [
            'name' => 'Flowers',
            'domain' => 'flowers-a.com',
            'username' => 'admin_flowers',
            'email' => 'admin@flowers-a.com',
        ],
        shouldSeed: true,
        reseller: $reseller,
    );
```

The console and the reseller panel both call this and differ only in which
reseller they resolve, so the flow exists once. It creates the tenant, the administrator
user, and the administrator role, then queues the work that finishes
provisioning.

`CompleteStoreProvisioningJob` finishes it through `CompleteStoreProvisioningAction`,
which seeds, caches routes, and activates the store, saving a checkpoint after
each step so a retry resumes where the last attempt stopped. A failed attempt,
and the job's final `failed()` hook, go through `FailStoreProvisioningAction`,
which never marks a store that is already ready. The job keeps the queue
concerns: retries, backoff, the per-store `WithoutOverlapping` lock, and the
request context.

### Reassigning a store's billing reseller

```php
use Misaf\VendraStore\Actions\AssignStoreResellerAction;

app(AssignStoreResellerAction::class)->execute($store, $reseller);  // hand it over
app(AssignStoreResellerAction::class)->execute($store, null);       // take it back
```

The receiving reseller gains a store, so this runs the same row lock and
`StoreQuota` check as creating one, and throws `SubscriptionLimitException` when
their plan is full. Re-selecting the reseller a store already has is a no-op rather
than a quota failure. The action names no reseller class — the reseller is a
`SubscriptionSubscriber` — which is what keeps this package installable without
`misaf/vendra-reseller`.

### Store domains

Every active domain resolves its store. One of them is the store's primary domain
(`is_primary`), its canonical host, which the panels show and `Store::primaryDomain()`
returns; the database allows only one live primary per store. `CreateStoreAction`
makes the store's first domain primary, and it stays primary for the life of the
store: nothing replaces, demotes or removes it.

The other active domains are aliases. `AddStoreDomainAliasAction` adds one and
`RemoveStoreDomainAliasAction` retires one as trashed history, refusing the
primary. The storefront answers on every active domain: its container's Traefik rule
lists the primary and each alias, and reconciliation treats a container routing a
different alias set as drift. Container labels cannot change in place, so each of
these actions moves the deployment's `domain` where needed and forces a redeploy.

For a temporary Cloudflare quick tunnel, add its exact `*.trycloudflare.com`
hostname as an active alias. That alias also serves the admin panel while the
store is accessible; `trycloudflare.com` alone does not match the tunnel hostname.
Remove the alias after the tunnel expires.

A reseller's plan decides which domains its stores may use. A domain outside
`*.{storefront.base_domain}` is custom (`StoreDomain::isCustom()`), and creating,
aliasing or replacing onto one needs the plan's `custom_domain` feature; with no base
domain configured nothing counts as custom. Adding an alias also respects the plan's
`domains_per_store` limit. Both throw `EntitlementExceededException`. Console-owned
stores are unrestricted. `Support\StoreTenantEntitlements` answers these questions
for every package through the support `TenantEntitlements` contract. When an
add crosses 80% or 100% of a limit, `recordAdded()` fires `StoreLimitApproached`.

### Operating and offboarding a store

`SuspendStoreAction` and `ReactivateStoreAction` own administrator-driven availability;
reactivation is allowed only after tenant provisioning is ready.
`RetryStoreProvisioningAction` resets a failed provisioning attempt and queues
the existing completion job. Storefront operations use the existing
start/stop/restart actions, while `RedeployStoreStorefrontAction` and
`RetryFailedStorefrontDeploymentAction` queue the established deployment job.

`OffboardStoreAction` is the supported removal path. It records a required
reason and prior active state in metadata, inactivates and soft-deletes the
store, and lets `StoreObserver` stop its storefront. Historical domains,
subscriptions, billing, and tenant data are retained. Restore through
`RestoreOffboardedStoreAction`, which rechecks reseller/quota constraints and only
restores active service when provisioning is ready.

### Deploying a storefront

```php
use Misaf\VendraStore\Actions\RequestStorefrontDeploymentAction;

$deployment = app(RequestStorefrontDeploymentAction::class)->execute($tenant, 'flowers-a.com', $form);
```

`RequestStorefrontDeploymentAction` → `ProvisionStorefrontJob` → `StorefrontDeployment`
is the only path. The job runs on its own `storefronts` queue
(`ProvisionStorefrontJob::QUEUE`), served by the single worker that holds a
runtime socket.

The console create form may explicitly turn `create_storefront` off. The
shared `CreateStorePage` then creates the store and domain without calling
`RequestStorefrontDeploymentAction`; this is useful when local storefront source
runs outside the managed container runtime.

When a managed storefront is requested, choose its image, slug and default
storefront language. New deployments start with one enabled language; enabling
multiple languages requires an explicit opt-in, an enabled default and names
for every selected language. The host initializes the selected languages in a
new store's language inventory. Merchant edits on the Admin Storefront page
select from the store's active supported languages. The admin language inventory
remains independent of storefront participation.

The deployment's `configuration.localization` stores `defaultLocale`,
`enabledLocales` and `multilingual`. Provisioning publishes that policy via
`VF_TENANT_LOCALE_SETTINGS` under the Design System's default deployment key.
The fingerprint includes the persisted configuration, so edits converge through
the existing after-commit forced redeployment flow. Disabling a storefront
language retains its saved translations but omits its public profile name.
Remove a participating language from the storefront before deactivating it in
the store inventory.

Existing deployments without a saved locale policy retain the image's legacy
locale configuration. Confirm the effective languages and default from the
running deployment before explicitly saving an equivalent policy. This is
especially important for manually provisioned locale overrides. Compatible
images consume the persisted policy on redeploy; a rollback image that lacks
the locale contract cannot enforce explicit single-language settings.

Sample contact, location and social details complete the creation configuration.
The tenant administrator replaces the samples on the Admin Storefront page.
The page also holds localized names and descriptions and trust seals. The
storefront's price currency follows the store's default currency, synced on
save and whenever that default changes. Contact, location and social tabs
appear while the store has a managed storefront.

Status is written only through the model's `markProcessing()`, `markReady()`,
`markRequested()` and `markFailed()`, which enforce the
`Enums\StorefrontDeploymentStatus` transition table and throw
`InvalidStorefrontTransitionException` otherwise. A job attempt that throws with
retries left stays `Processing`; only `ProvisionStorefrontJob::failed()` writes
`Failed`.

`StorefrontDeployment::query()->requestedBetween($from, $until)` matches
deployments requested on or between two calendar days; either bound may be null.

### The provisioner port

| Method | Purpose |
| --- | --- |
| `provision(StorefrontProvisionRequest)` | Places the storefront, replacing any predecessor. |
| `start` / `stop` / `restart` | Lifecycle, by `StorefrontReference`. |
| `destroy(StorefrontReference)` | Removes it entirely; absent is success. |
| `observe(StorefrontReference)` | A `StorefrontObservation` of what is actually running. |
| `logs(StorefrontReference, int $lines = 200)` | Recent output, for diagnosing a failure. |

Idempotence is contractual: provisioning twice leaves one storefront, starting a
running one succeeds, stopping a stopped one succeeds. Reconciliation and retry
depend on it. `observe()` must never answer "absent" for a runtime it could not
reach — a converge pass would read that as a missing storefront and rebuild a
healthy one.

`Services\ContainerStorefrontProvisioner` is the one implementation, bound in
`StoreServiceProvider`. Callers type-hint the contract and never learn which
adapter answered.

## Commands

```bash
php artisan vendra-store:status [--runtime]     # deployments from the database
php artisan vendra-store:reconcile [--sync]     # converge every runtime with intent
php artisan vendra-store:redeploy [--sync]      # rebuild everything meant to be up
php artisan vendra-store:retry-failed [--sync]  # retry deployments marked failed
php artisan vendra-store:lifecycle {start|stop|restart|status|logs} {slug}
```

`vendra-store:reconcile` is cheap and safe to repeat: it corrects with the
narrowest verb that works, so a converged estate comes through a pass untouched.
It compares the container's `io.vendra.configuration-fingerprint` label with
the fingerprint of the saved deployment configuration. Configuration, image,
and domain drift trigger replacement before a stopped container is started.
Unchanged containers are simply started. Reading logs also requires the
platform ownership label.
Reach for `vendra-store:redeploy` only for a change convergence cannot see — an
image republished under the same reference, or an edge label that only a fresh
container will carry. `vendra-store:lifecycle` records intent, so a storefront
stopped there stays stopped through the next pass.

### Runtime health

Panels run in the web container, which holds no runtime socket, so they never
probe the runtime. `Jobs\RecordStorefrontRuntimeHealthJob` runs on the
`storefronts` queue (the host schedules it every minute) and
`Actions\RecordStorefrontRuntimeHealthAction` records the runtime status and
the storefront network as a `Support\StorefrontRuntimeHealthReport`. Read the
latest one with `Support\StorefrontRuntimeHealth::latest()`; a report older
than five minutes is stale, meaning the worker or the scheduler stopped.

Per-storefront observation and logs use `Support\StorefrontRuntimeSnapshots::latest()`.
Missing results queue `RecordStorefrontRuntimeSnapshotJob` on `storefronts`; only
the worker calls the provisioner through `RecordStorefrontRuntimeSnapshotAction`.
Requests are throttled, and observation and log results expire after 30 seconds.
Snapshots use the central shared cache as plain arrays, keyed by deployment and
requested storefront configuration. Errors remain distinct from an absent
container. Use an asynchronous database, Redis, SQS, or Beanstalkd queue connection;
these reads never fall back to running synchronously in the web process.

`Support\StoreStatusCounts::for(?Builder $stores)` counts stores per
`StoreStatus` in one grouped query, using the same rule as `Store::status()`.
`StoreStatusCounts::NEEDING_ATTENTION` lists the unsettled statuses
`needingAttention()` sums, so a link to the matching stores filters the same set.

## Filament

This package ships the shared building blocks — `Filament\Pages\CreateStorePage`,
`Filament\Schemas\StorefrontConfigurationFields`,
`Filament\RelationManagers\DomainsRelationManager` (a store's domains; panels
subclass it and supply their `Filament\Actions\AddDomainAliasTableAction` header
action and `Filament\Actions\RemoveDomainAliasTableAction` row action, which
carry the panel's access rules),
`Filament\Widgets\StoreStatusOverview` (a panel supplies the stores it may see and
the filtered list URLs), `Filament\Widgets\StorePlanUsage` (a store record's usage
against each plan limit, listed only when `hasStats()`), and
`Filament\Concerns\BuildsDailyTrend` — rather than panel resources. The console
and reseller panels own those and differ only in which reseller they resolve as
the store's billing reseller.

## Storefront analytics

The platform analytics collector writes accepted batches through
`RecordStorefrontAnalyticsAction`. Each event belongs to a store and is
recorded with its event time, receipt time, and validated parameters. Analytics
rows are removed when the store is permanently deleted.
