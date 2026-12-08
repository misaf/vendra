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
Check the deployed tag if a report depends on a specific version. The
[triage guide](docs/github-automation.md#triage-affected-versions) covers
checking affected branches and maintaining version labels.

## Review a backport

The source release branch runs backport automation. On `1.x`, review the
incoming PR against the source change, check the `Summary` result, and merge
it manually when it is ready. For a manual backport, branch from `origin/1.x`,
cherry-pick the relevant source commits with `git cherry-pick -x`, and link
the source PR in the new PR.
