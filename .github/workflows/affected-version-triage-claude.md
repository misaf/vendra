---
name: Affected version triage (Claude)
description: Assess which Vendra branches are affected by an issue.
on:
  issues:
    types: [opened, labeled]
  roles: all
  github-token: ${{ secrets.GITHUB_TOKEN }}
  status-comment: false
if: >-
  vars.VENDRA_VERSION_TRIAGE == 'claude' &&
  github.event.issue.state == 'open' &&
  !contains(github.event.issue.labels.*.name, 'version/triage-locked') &&
  (github.event.action == 'opened' || github.event.label.name == 'version/reassess')
permissions:
  contents: read
  issues: read
concurrency:
  group: >-
    affected-version-triage-${{ vars.VENDRA_VERSION_TRIAGE == 'claude' && (github.event.action == 'opened' || github.event.label.name == 'version/reassess') &&
    format('issue-{0}', github.event.issue.number) || format('run-{0}', github.run_id) }}
  cancel-in-progress: true
engine:
  id: claude
  model: claude-opus-5-5
  args: [--effort, medium]
excluded-env: [GITHUB_TOKEN, GH_TOKEN]
network:
  allowed: [claude]
  hosted-web: false
timeout-minutes: 10
max-turns: 24
checkout: false
tools:
  github:
    allowed: [list_branches, get_file_contents]
imports:
  - shared/affected-version-triage.md
---

Apply the shared assessment instructions to the triggering issue.
