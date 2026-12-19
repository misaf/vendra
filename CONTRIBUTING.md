# Contributing to Vendra

## Develop a package

After following the [quick start](README.md#quick-start), edit the package
under `packages/`. The host uses Composer path repositories for local changes.
If the package is new, add it to the host's [Composer manifest](composer.json).
Run `composer dump-autoload` after autoload changes, or
`composer update vendor/package` when its dependency metadata needs refreshing.

Update the package README when its setup, configuration, or usage changes.
See [repository guidance](AGENTS.md) for the documentation contract.

## Run checks

Run focused checks from the monorepo root. Use the package name as its test
suite, or pass `--filter` for one behavior. Package READMEs give the suite to use.

```bash
php artisan test --parallel --compact --testsuite=vendra-product
composer stan
vendor/bin/pint --dirty --format agent
```

Expand to the full suite with `composer test` as needed. Run serially when
debugging or testing shared resources that cannot be isolated.

Pest's `smoke` group covers host bootstrap and the public storefront settings
API. Its `integrity` group covers the fresh schema and order stock restoration.
Run either independently:

```bash
vendor/bin/pest --group=smoke
vendor/bin/pest --group=integrity
```

GitHub Actions runs two native Pest shards as separate jobs. The required
Summary check requires both shards and the MySQL and Redis job to pass. Use
**Re-run failed jobs** to rerun a failed shard. Each attempt keeps its JUnit
report for seven days. Reproduce a shard locally from the provisioned test
environment, replacing `1/2` with the shard from the failed job:

```bash
vendor/bin/pest --parallel --shard=1/2 --exclude-group=local-only \
  --fail-on-empty-test-suite --fail-on-incomplete --fail-on-skipped \
  --log-junit=/tmp/vendra-pest.xml
```

The `local-only` group covers checks that need untracked inputs unavailable
on CI runners. The Boost check needs a local `boost.json`, and the storefront
container check needs an explicitly selected local Design System image.
The MySQL and Redis tests run in a separate job with dedicated services.

If provider discovery is stale, run `php artisan package:discover`. Clear
cached configuration with `php artisan config:clear`. Use `npm run dev` or
`npm run build` for frontend changes.

## Maintain AI guidance

Use [project context](.ai/project-context.md) for the architecture overview and
[shared rules](.ai/rules/index.md) for conventions that apply across the
monorepo. Package architecture and public contracts belong in that package's
`resources/boost/guidelines/`. Put task steps and verification in its
`resources/boost/skills/`. Both directories travel with the package when it is
split. In an installed package, read them under `vendor/misaf/vendra-<name>/`.
Boost discovers resources for direct dependencies. When MCP or agent skill
installation is unavailable, read the files directly and use the local source,
Composer metadata and tests.

After installing Composer dependencies, set up Boost once:

```bash
php artisan boost:install --guidelines --skills
```

For the committed baseline, select all `misaf/vendra-*` packages and Codex
(the agent that writes `AGENTS.md`). Boost stores these selections in local
`boost.json`. Use `php artisan boost:list-skills` to check package skill
discovery. After changing rule paths, package resources or Boost dependencies,
refresh from the monorepo root:

```bash
php artisan boost:index-rules
php artisan boost:update --no-interaction --no-discover
git diff -- AGENTS.md .ai/rules/index.md
```

If the package set changes, rerun `boost:install` to update the selection before
refreshing. Review and commit the complete generated block in `AGENTS.md`
with its sources. Keep personal Boost configuration and generated agent skill
directories local.

## Choose a target branch

Use the default release branch for compatible fixes, the affected release
branch for branch-specific fixes, and `master` for the next major version.
Do not target retired branches such as `1.x`. Check the deployed tag if a
report depends on a specific version. The
[triage guide](docs/github-automation.md#triage-affected-versions) covers
checking affected branches and maintaining version labels.

## Verify a backport

Backport fixes from a newer release branch to an older, supported release
branch. Do not use `backport/1.x`. Use `master` for the next major version.

1. On the source pull request, add `backport/<major>.x` for an older release branch before merging.
2. After merging, check that exactly one backport pull request opens for that target branch.
3. Wait for the target branch's `Summary` check and review the diff before merging manually.
4. If you rerun the source workflow, verify that it skips the existing backport instead of opening a duplicate.

## Resolve a conflict or backport manually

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

For a signed backport, add `-S` to each `git cherry-pick` command, enable
`commit.gpgsign` before continuing any conflict resolution, and confirm GitHub
shows **Verified** on each commit. See the [maintainer setup](docs/github-automation.md#backporting-changes)
for app access and signature behavior.
