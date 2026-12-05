---
name: Affected version triage (OpenAI)
description: Assess which Vendra branches are affected by an issue.
on:
  issues:
    types: [opened, labeled]
  roles: all
  github-token: ${{ secrets.GITHUB_TOKEN }}
  status-comment: false
if: >-
  vars.VENDRA_VERSION_TRIAGE == 'openai' &&
  github.event.issue.state == 'open' &&
  !contains(github.event.issue.labels.*.name, 'version/triage-locked') &&
  (github.event.action == 'opened' || github.event.label.name == 'version/reassess')
permissions:
  contents: read
  issues: read
concurrency:
  group: >-
    affected-version-triage-${{ vars.VENDRA_VERSION_TRIAGE == 'openai' && (github.event.action == 'opened' || github.event.label.name == 'version/reassess') &&
    format('issue-{0}', github.event.issue.number) || format('run-{0}', github.run_id) }}
  cancel-in-progress: true
engine:
  id: codex
  model: gpt-6.2-sol
  config: |
    model_reasoning_effort = "medium"

    [mcp_servers.github]
    enabled_tools = ["list_branches", "get_file_contents"]
models:
  providers:
    openai:
      models:
        gpt-6.2-sol:
          # Standard USD per token. This model is absent from the pinned gh-aw pricing catalog.
          # https://developers.openai.com/api/docs/models/gpt-6.2-sol
          cost:
            input: "2e-06"
            output: "1e-05"
            cache_read: "1e-07"
            cache_write: "2.5e-06"
excluded-env: [GITHUB_TOKEN, GH_TOKEN]
network:
  allowed: [codex]
  hosted-web: false
timeout-minutes: 10
max-turns: 24
checkout: false
imports:
  - shared/affected-version-triage.md
---

Apply the shared assessment instructions to the triggering issue.
