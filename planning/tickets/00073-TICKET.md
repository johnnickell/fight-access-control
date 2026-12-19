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

Planned TASK priorities 61–62: preview a managed-policy sync; apply a managed-policy sync.

## Acceptance evidence

- Prove `access:managed:sync` previews without writes and that `--apply` is a separate explicit action through native CLI composition. Repeating unchanged input performs no writes.
- Verify stable managed IDs, exact rule and grant reconciliation, refusal of conflicts that require a separate decision, atomic changes and applicable audit. Follow the [Permission matrix](../permission-matrix.md) and preserve project-owned policy.
- No HTTP or MCP tool, custom definition form, or authority migration is included.

## Child Tasks

No Tasks recorded.
