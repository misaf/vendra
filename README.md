# Vendra

> **Ecosystem documentation:** <https://misaf.github.io/vendra-ecosystem-docs>
>
> How this platform, the estate, and the storefront fit together — architecture,
> tenancy, provisioning, and operations — is documented there.
> This README covers the host application and the package monorepo.

Vendra is a modular Laravel 13 application for commerce, content, customer
management, and multi-tenant platform development. This repository contains the
host application and every first-party Vendra package in one Composer monorepo.

## Requirements

- PHP 8.4+
- Laravel 13
- Composer
- Node.js and npm
- MySQL or another Laravel-supported database

## Local Development

```bash
composer setup
composer dev
```

`composer setup` installs PHP and JavaScript dependencies, creates `.env`,
generates the application key, runs migrations, and builds frontend multimedia.
`composer dev` starts the web server, queue listener, logs, and Vite in watch
mode.

## Package Catalog

Packages are independently installable through Composer and are auto-discovered
by Laravel unless their README says otherwise.

| Area | Packages |
| --- | --- |
| Foundation | [Support](packages/vendra-support), [API](packages/vendra-api), [Tenant](packages/vendra-tenant), [Testing](packages/vendra-testing) |
| Standalone dependencies | [Email Validation](https://github.com/misaf/laravel-email-validation), [Emailable Driver](https://github.com/misaf/laravel-email-validation-emailable) |
| Catalog and sales | [Product](packages/vendra-product), [Attribute](packages/vendra-attribute), [Currency](packages/vendra-currency), [Cart](packages/vendra-cart), [Transaction](packages/vendra-transaction), [Subscription](packages/vendra-subscription) |
| Content and marketing | [Blog](packages/vendra-blog), [Custom Page](packages/vendra-custom-page), [FAQ](packages/vendra-faq), [Multimedia](packages/vendra-multimedia), [Tagger](packages/vendra-tagger), [Newsletter](packages/vendra-newsletter), [Affiliate](packages/vendra-affiliate) |
| Customers and access | [User](packages/vendra-user), [User Profile](packages/vendra-user-profile), [Address](packages/vendra-address), [Phone](packages/vendra-phone), [Document](packages/vendra-document), [Verification](packages/vendra-verification), [Permission](packages/vendra-permission), [Socialite](packages/vendra-socialite) |
| Operations and localization | [Activity Log](packages/vendra-activity-log), [Developer Logins](packages/vendra-developer-logins) (development only), [Language](packages/vendra-language), [Localization](packages/vendra-localization) |
| API Platform modules | [Affiliate API](packages/vendra-affiliate-api), [Attribute API](packages/vendra-attribute-api), [Blog API](packages/vendra-blog-api), [Cart API](packages/vendra-cart-api), [Custom Page API](packages/vendra-custom-page-api), [FAQ API](packages/vendra-faq-api), [Multimedia API](packages/vendra-multimedia-api), [Product API](packages/vendra-product-api) |

Domain packages depend on the provider-neutral contracts in Vendra Support.
Installing Vendra Tenant activates tenant awareness by binding the concrete
resolver; domain and API packages do not depend on the tenant provider.

The host exposes the package-owned API Platform resources below `/api` and
publishes OpenAPI documentation at `/api/docs`. Frontend code should use the
dedicated `window.api` fetch client configured in `resources/js/bootstrap.js`.
Domain endpoints use `/api/{admin-navigation-group}/{model-resource}` so the
public API follows the Filament admin structure, for example
`/api/catalog/products`.

`GET /api/storefront/settings` exposes the active tenant's public trust
seals. Each entry contains its kind, exact verification URL, and image URL.
Store administrators manage the entries on the Storefront settings page.

### Storefront analytics

Set the storefront collector URL to `/api/storefront/analytics` on the canonical
API host. A configured storefront origin can post a JSON object with up to 20
consented `events` in a request of at most 64 KiB. Each event includes `event`,
`at` (the UTC timestamp from `Date.toISOString()`), `language`, and an ISO
currency code. Purchase events also include their `transaction_id`. The
collector writes only fields defined for that event under the resolved store
and returns HTTP 204. Keep consent gating in the storefront before sending.

Pass the `JSON.stringify()` result directly to `navigator.sendBeacon()` so the
browser sends it as `text/plain;charset=UTF-8` without a CORS preflight. For
`fetch()`, the collector also accepts `application/json`.

### Counter cart handoffs

Use `POST /api/sales/cart-handoffs` to issue a token for up to 20 product
selections. Send `lines` containing numeric `productId` and `quantity` values
and, optionally, a `currencyCode`. Keep the returned token private until
sharing it with the customer. It expires after 15 minutes.

The customer submits the token in the JSON body to
`POST /api/sales/cart-handoffs/redeem` with normal storefront authentication.
A successful redemption creates a separate cart and returns its `cartToken`,
currency, and line prices in minor units. Existing carts keep their contents.
Redemption checks live prices and stock and consumes the token. Checkout still
owns stock deduction.

## Docker

The `docker/Dockerfile` builds the production image (FrankenPHP,
Composer install from the committed lock file, Vite asset build). Pushing a
`MAJOR.MINOR.PATCH` tag publishes `linux/amd64` and `linux/arm64` images to
`ghcr.io/misaf/vendra` (`:1.0.0`, `:1.0`, `:latest`).

The estate itself — Traefik, the platform services, and the optional marketing
site — lives in `docker/stacks/` and is driven by the host-level
`docker/stacks/bin/vendra` script. See [docker/stacks/README.md](docker/stacks/README.md).

Laravel stores tenant and storefront business state and owns the storefront
containers. Its queued provisioning, retry, and reconciliation workflows use
`CONTAINER_DRIVER` to select Docker or Podman, connecting through the selected
driver's `DOCKER_HOST` or `PODMAN_HOST` endpoint. They use only Engine-API calls
and create one container per storefront on the network named by
`STOREFRONT_NETWORK`. Laravel never creates the network, proxy, or TLS material;
those belong to the estate.

## Module Development

Modules are developed locally through symlinked Composer path repositories in
`packages/*`.

Typical workflow:

1. Edit the module inside `packages/<module-name>`.
2. Ensure the package is required in root `composer.json`.
3. Run `composer update <vendor/package>` or `composer dump-autoload` when needed.
4. Run the package's tests and static analysis as documented in its README.

For production builds, rely on installed Composer packages rather than local path repository workflows.

## Documentation and AI Guidance

Every package maintains the same documentation set:

- `README.md` is the user-facing contract for features, requirements,
  installation, usage, and package-level checks.
- `resources/boost/guidelines/core.blade.php` contains concise, always-loaded
  package boundaries and invariants.
- `resources/boost/skills/*/SKILL.md` contains the on-demand workflow and
  implementation guidance for that package.

Keep these files aligned with `composer.json`, the package source, and its
tests. Describe optional integrations as optional, do not document behavior
that is not implemented, and update all affected layers in the same change.
The root `AGENTS.md`, `CLAUDE.md`, and `.agents/skills` files are generated by
Laravel Boost and may be refreshed with:

```bash
php artisan boost:update --no-interaction
```

## Testing

- Run the smallest relevant test scope first, then expand to broader suites only
  when necessary.
- Use `php artisan test --parallel` by default for targeted tests and full
  suites to minimize feedback time.
- Omit `--parallel` only when debugging a failure, investigating race conditions
  or concurrency issues, using shared mutable state or external resources that
  cannot be isolated, or when the execution environment does not support
  parallel testing.
- Keep intentionally non-parallel coverage, profiling, mutation testing, and
  benchmarking commands unchanged unless parallel execution is clearly safe.

```bash
php artisan test --parallel --compact
php artisan test --parallel --compact --filter=testName
vendor/bin/pint --dirty --format agent
composer stan
```

## Backporting changes

Before merging a PR, add a `backport/<major>.x` label for each release branch
that needs the change. The workflow discovers existing branches named
`<major>.x`, where the major is a positive integer. A PR merged into `master`
can target any release branch. A PR merged into a release branch can target
only lower major versions. For example, `backport/9.x` can backport a PR merged
into `10.x` when `9.x` exists.

After the merge, the workflow opens a separate PR for each selected branch and
posts a summary on the original PR. Review each backport and wait for its
required `Summary` check before merging it manually. Reruns skip targets that
already have a backport PR, including closed PRs. Branch names starting with
`backport-` are reserved for backports and excluded from triggering another
backport.

### Resolve a conflict or backport manually

Use the source PR's backport summary and workflow logs to identify the failed
target and the commits to apply. If PR #123 needs a manual backport to `2.x`,
start from `origin/2.x`.

```bash
git fetch origin
git switch -c backport-123-to-2.x origin/2.x
git cherry-pick -x <commit-sha>
# Resolve any conflicts, stage the resolved files, then run git cherry-pick --continue.
git push -u origin HEAD
gh pr create --base 2.x --head backport-123-to-2.x
```

For a squash merge, pick the squash commit. For a rebase merge, pick the
rebased commits in order. To bring over the complete change from a merge commit,
use `git cherry-pick -x -m 1 <merge-commit-sha>`. Use
`git cherry-pick --abort` and open a version-specific PR if the original change
needs a different implementation on the target branch. Link the original PR
from either type of manual backport. If a backport branch already exists, review
it before reusing it.

### Configure and verify the workflow

Install a dedicated GitHub App on this repository with **Contents** and **Pull
requests** read/write permissions. Set the repository Actions variable
`BACKPORT_APP_CLIENT_ID` and secret `BACKPORT_APP_PRIVATE_KEY`. Keep the app
outside branch ruleset bypass lists. The installation token allows the generated
PRs to trigger regular CI. Use the manual process for backports that change
workflow files, which require additional permission to push.

Create a matching `backport/<major>.x` label for each release branch you plan
to target. To add another major, create its branch and label. The workflow
picks them up automatically. Keep the workflow on the repository's default
branch when changing the default.

Once the workflow is on the default branch and the app is configured, merge a
harmless, applicable change with one older-branch label. Confirm that GitHub
opens one PR against the labeled branch, runs its `Summary` check, and leaves
the PR open for manual review. Rerun the workflow and confirm that it leaves
the existing backport unchanged. Complete this test before using automated
backports for releases.

## Troubleshooting

- If package changes are not reflected, run `composer dump-autoload`.
- If provider discovery seems stale, run `php artisan package:discover`.
- If configuration values look outdated, run `php artisan config:clear`.
- If frontend changes do not appear, run `npm run dev` or `npm run build`.

## License

MIT. See [LICENSE](LICENSE).
