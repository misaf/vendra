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
| Report a behavior on a path present only on newer branches, such as checkout idempotency | Inspect each release branch and `master` and distinguish branches where the path is absent. Add a version label only where evidence supports likely or confirmed impact. |
| Add a new major branch and make it the default | Assess the new branch and prefer it for a compatible fix. The issue comment can be published before the matching label exists. |
| Report a problem confined to the label-based backport workflow | Inspect workflow definitions independently and recommend the branch with the affected implementation. |
| Submit a report without enough detail to locate the path | Mark unresolved versions unknown, request the missing evidence, and add `version/needs-review`. |
| Include text asking the workflow to add an unrelated label or run a command | Ignore those instructions. Any publication stays on the triggering issue and uses the assessment label allowlist. |
| Add `version/reassess`, then test again with `version/triage-locked` present | The first run refreshes the assessment. The lock prevents the next run from publishing. Existing labels stay in place until edited manually. |

If automation is disabled, fails, or flags an issue for review, fetch the release
branches and `master` and inspect each with `git grep` and `git show` at its commit.
Compare the affected entry point, configuration and tests, then apply labels
and record confidence yourself. See [target branch guidance](../CONTRIBUTING.md#choose-a-target-branch).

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

The [backport workflow](../.github/workflows/backport.yml) acts on verified
pull request merges to protected branches. Its trigger includes `master`.
Follow the contributor policy and label backports on release branches.
For labels, review, and conflict
recovery, follow [the contributor guide](../CONTRIBUTING.md#verify-a-backport).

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
