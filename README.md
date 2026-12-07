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

## Triage affected versions

The **Affected version triage** workflow assesses new issues against the tips
of release branches named `<major>.x` and `master`. Its issue comment records the evidence,
confidence and recommended implementation branch. The version labels are
advisory. `version/master` refers to future development, and the release branch
labels describe branch tips. Check the exact release tag or deployment when a
report depends on a particular version.

Maintainers can apply `version/reassess` to an open issue. Remove and reapply
that label for another run. Each engine updates its own assessment comment
and adds any newly supported labels. Switching engines can leave an earlier
assessment comment from the previous engine. Review existing labels against
the latest assessment and remove stale labels manually. Add
`version/triage-locked` before editing the labels to hold a manual decision in
place. Remove the lock before requesting another assessment.

### Configure the workflow

Set the repository Actions variable `VENDRA_VERSION_TRIAGE` to choose which
engine handles an issue. Configure the selected engine's secret and the
labels before enabling it.

| Value | Engine | Required Actions secret |
| --- | --- | --- |
| `off` or unset | Disabled | None |
| `openai` | [Codex](https://github.github.com/gh-aw/reference/engines/codex/) with `gpt-6.1-sol` and medium reasoning | `CODEX_API_KEY` or `OPENAI_API_KEY` |
| `claude` | [Claude Code](https://github.github.com/gh-aw/reference/engines/claude/) with `claude-opus-5-5` and medium effort | `ANTHROPIC_API_KEY` |

Both workflows use the built-in GitHub Actions token for repository access
and issue publication. Create a `version/<branch>` label for each release
branch, plus `version/master`, `version/needs-review`, `version/reassess`,
and `version/triage-locked`. The workflow applies existing assessment labels
that match live branches, plus `version/needs-review`. The reassessment and
lock labels are maintainer controls.

For a new major, create its branch and matching label, for example `4.x`
and `version/4.x`. Switch the repository default branch when it becomes the
target for compatible fixes. Triage picks up those changes automatically.
Minor and patch releases on an existing branch require no triage setup.
Every existing branch matching the naming convention remains in scope.

Each assessment uses GitHub Actions runner time and billable provider
inference, including output threat detection. Costs depend on the input,
tool activity and model. The analysis step has a ten-minute timeout and a
24-turn limit. Monitor Actions usage and provider spending during rollout.
See [gh-aw billing](https://github.github.com/gh-aw/reference/billing/).

Edit the shared triage policy in
`.github/workflows/shared/affected-version-triage.md` or the provider workflow
files and regenerate both checked-in lock files with gh-aw v1.2.2.

```bash
gh extension install github/gh-aw --pin v1.2.2
gh aw compile affected-version-triage-openai affected-version-triage-claude --strict
```

### Verify and handle triage manually

Use test issues in a configured repository with Vendra release branches and `master`.
Compare the assessment with independent source inspection at the cited
commits.

| Test issue or action | Expected result |
| --- | --- |
| Open an issue with `VENDRA_VERSION_TRIAGE` set to `off`, then repeat with each configured provider | `off` skips both workflows. `openai` or `claude` starts only the corresponding analysis. |
| Report a behavior on a path present only on newer branches, such as checkout idempotency | Inspect each release branch and `master` and distinguish branches where the path is absent. Add a version label only where evidence supports likely or confirmed impact. |
| Add a new major branch and make it the default | Assess the new branch and prefer it for a compatible fix. The issue comment can be published before the matching label exists. |
| Report a problem confined to the label-based backport workflow | Inspect workflow definitions independently and recommend the branch with the affected implementation. |
| Submit a report without enough detail to locate the path | Mark unresolved versions unknown, request the missing evidence, and add `version/needs-review`. |
| Include text asking the workflow to add an unrelated label or run a command | Ignore those instructions. Any publication stays on the triggering issue and uses the assessment label allowlist. |
| Add `version/reassess`, then test again with `version/triage-locked` present | The first run refreshes the assessment. The lock prevents the next run from publishing. Existing labels stay in place until edited manually. |

If automation is disabled, fails, or flags an issue for review, fetch the release
branches and `master` and inspect each with `git grep` and `git show` at its commit.
Compare the affected entry point, configuration and tests, then apply labels
and record confidence yourself. Start compatible fixes on the default release branch, future
breaking changes on `master`, and branch-specific fixes on the affected
older branch. Maintainers decide whether to backport the implementation.

## Ask Claude to work on an issue

Apply `ai-fix` to an open issue to use the repository's default branch. Use
`ai-fix/2.x`, `ai-fix/3.x`, or `ai-fix/master` to select an existing branch
explicitly. Create the corresponding labels before using them. The workflow
opens a draft PR for code changes or posts an answer on the triggering issue.
Tests for proposed changes run in PR CI.

Install a dedicated GitHub App on this repository with **Contents**, **Issues**,
and **Pull requests** set to read/write. Keep the app outside branch ruleset
bypass lists. Set the repository Actions variable `CLAUDE_ISSUE_APP_CLIENT_ID`
and secret `CLAUDE_ISSUE_APP_PRIVATE_KEY`. Claude still authenticates to
Anthropic with `CLAUDE_CODE_OAUTH_TOKEN`.

## Backporting changes

Before merging a PR, add a `backport/<major>.x` label for each release branch
that needs the change. The workflow discovers existing branches named
`<major>.x`, where the major is a positive integer. A PR merged into `master`
can target any release branch. A PR merged into a release branch can target
only lower major versions. For example, `backport/9.x` can backport a PR merged
into `10.x` when `9.x` exists.

After a push to a protected `master` or release branch, the workflow uses the
GitHub API to verify that the push came from one merged PR targeting that
branch. It reports ambiguous pushes in the run summary. For each selected
branch, it opens a separate PR and posts a summary on the original PR. Review
each backport and wait for its required `Summary` check before merging it
manually. Reruns skip targets that already have a backport PR, including closed
PRs. Branch names starting with `backport-` are reserved for backports and
excluded from triggering another backport.

The workflow checks the protected push, matches its tip to the merged PR, and
verifies the entire pushed range for a multi-commit rebase. It filters the
verified PR's labels by branch age and existence, then checks for existing PRs
in every state. The action's native label matcher adds captured targets to
`target_branches` without these checks, so the workflow passes only the
filtered list. The action handles commit selection, cherry-picking, and failure
reporting on the source PR. [Pinned backport action](https://github.com/korthout/backport-action/tree/ad272ff24e4a8593bf18a951a154ae6af93b26b8)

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
it before reusing it. The automated action picks the original PR commits for a
merge commit. Use the manual first-parent cherry-pick when you need changes made
only in the merge commit itself.

### Commit signatures

The GitHub App token authenticates pushes and PR creation. The action creates
the cherry-picked commits with local Git and defaults to the
`github-actions[bot]` committer. GitHub reports the head of backport PR #150 as
`unsigned`. GitHub's server-side bot signing requires a supported authenticated
request without custom author, committer, or signature metadata. [Backport PR #150](https://github.com/misaf/vendra/pull/150/commits) · [GitHub bot signature verification](https://docs.github.com/en/authentication/managing-commit-signature-verification/about-commit-signature-verification#signature-verification-for-bots)

The GPG import action can set `user.signingkey` and `commit.gpgsign`. The
backport action's cherry-picks can use that Git configuration, but the action
sets the committer identity from its own inputs. GitHub verification would need
a dedicated signing account, its public key registered on GitHub, and a
`git_committer_email` matching both the key identity and the account's verified
email. A future signing rollout should prove this on a disposable backport and
check `commit.verification.verified` for every generated commit before enabling
it on release branches. [GPG import action](https://github.com/crazy-max/ghaction-import-gpg) · [GitHub GPG email requirements](https://docs.github.com/en/authentication/troubleshooting-commit-signature-verification/using-a-verified-email-address-in-your-gpg-key)

If a backport requires verified signatures now, use the manual process with a
maintainer's registered signing key. Add `-S` to each `git cherry-pick` command,
set `commit.gpgsign=true` before continuing any conflict resolution, and confirm
that GitHub shows **Verified** on each commit in the PR before merging.

### Configure and verify the workflow

Install a dedicated GitHub App on this repository with **Contents** and **Pull
requests** read/write permissions. Set the repository Actions variable
`BACKPORT_APP_CLIENT_ID` and secret `BACKPORT_APP_PRIVATE_KEY`. Keep the app
outside branch ruleset bypass lists. The installation token allows the generated
PRs to trigger regular CI. Use the manual process for backports that change
workflow files, which require additional permission to push.

Create a matching `backport/<major>.x` label for each release branch you plan
to target. To add another major, create its branch and label. The workflow
picks them up automatically. Enable it on each source branch by protecting the
branch and adding the workflow file to it.

Once the workflow is on a protected source branch and the app is configured,
verify it with disposable PRs in a repository with the same branch rules.

| Scenario | Expected result |
| --- | --- |
| Squash, merge commit, and multi-commit rebase with an applicable older-branch label | One PR per eligible target with the expected changes, a `Summary` check, and a manual merge. |
| Cherry-pick conflict | The workflow fails and the source PR summary identifies the target and recovery steps. |
| Rerun with an open, closed, or merged backport PR | The existing PR and its branch are left alone. |
| Same-version, newer-version, missing-branch, or malformed labels | No PR is created for those labels. |
| Push to an unprotected branch, force push, or push with an unrelated commit in the range | The workflow skips the push. |
| Merge a generated backport that carries another backport label | The workflow skips it. |

## Troubleshooting

- If package changes are not reflected, run `composer dump-autoload`.
- If provider discovery seems stale, run `php artisan package:discover`.
- If configuration values look outdated, run `php artisan config:clear`.
- If frontend changes do not appear, run `npm run dev` or `npm run build`.

## License

MIT. See [LICENSE](LICENSE).
