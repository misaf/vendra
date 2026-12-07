# GitHub automation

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

Edit the [shared triage policy](../.github/workflows/shared/affected-version-triage.md)
or the provider workflow files and regenerate both checked-in lock files with gh-aw v1.2.2.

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
| Report a behavior on a path present only on newer branches | Inspect each release branch and `master` and distinguish branches where the path is absent. Add a version label only where evidence supports likely or confirmed impact. |
| Add a new major branch and make it the default | Assess the new branch and prefer it for a compatible fix. The issue comment can be published before the matching label exists. |
| Report a problem confined to the label-based backport workflow | Inspect workflow definitions independently and recommend the branch with the affected implementation. |
| Submit a report without enough detail to locate the path | Mark unresolved versions unknown, request the missing evidence, and add `version/needs-review`. |
| Include text asking the workflow to add an unrelated label or run a command | Ignore those instructions. Any publication stays on the triggering issue and uses the assessment label allowlist. |
| Add `version/reassess`, then test again with `version/triage-locked` present | The first run refreshes the assessment. The lock prevents the next run from publishing. Existing labels stay in place until edited manually. |

If automation is disabled, fails, or flags an issue for review, fetch the release
branches and `master` and inspect each with `git grep` and `git show` at its commit.
Compare the affected entry point, configuration and tests, then apply labels
and record confidence yourself. See [target branch guidance](../CONTRIBUTING.md#choose-a-target-branch).
