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
