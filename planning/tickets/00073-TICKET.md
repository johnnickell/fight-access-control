---
id: TICKET-00073
epic: EPIC-00022
title: Qualify managed policy preview and apply
status: needs-triage
---

# Qualify managed policy preview and apply

## Outcome

A trusted local operator previews the code-defined policy and can explicitly apply an eligible change without silently replacing installed authority.

## Use cases

TASK priorities 61–62: preview a managed-policy sync; apply a managed-policy sync.

## Acceptance evidence

- Prove `access:managed:sync` previews without writes and that `--apply` is a separate explicit action through native CLI composition. Repeating unchanged input performs no writes.
- Verify stable managed IDs, exact rule and grant reconciliation, refusal of conflicts that require a separate decision, atomic changes and applicable audit. Follow the [Permission matrix](../permission-matrix.md) and preserve project-owned policy.
- Independent Review checks CLI admission, catalog validation, stable identity and transaction boundaries. Independent QA qualifies each mode through the native launcher on disposable PostgreSQL, using Symfony first. Record exact package and host inputs, reusable evidence and linked host follow-ups on each TASK. Run focused checks and the owning `./bin/build` for implementation changes.
- No HTTP or MCP tool, custom definition form, authority migration or Mercure feed is included.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 61 | [TASK-00330](../tasks/00330-TASK.md) | Qualify and align managed-policy preview | needs-triage |
| 62 | [TASK-00331](../tasks/00331-TASK.md) | Qualify and align applying managed policy | needs-triage |
