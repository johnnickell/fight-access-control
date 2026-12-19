---
id: TICKET-00074
epic: EPIC-00022
title: Qualify Agent identity, lifecycle, credentials and direct grants
status: needs-triage
---

# Qualify Agent identity, lifecycle, credentials and direct grants

## Outcome

A host authenticates Agents through the supported package contract. Authorized callers can administer exact Agents and recover credential operations without returning credentials on an administration surface.

## Use cases

TASK priorities 63–80, in order: provision an Agent; check credential-operation status; authenticate an Agent; read and update own Agent profile; list and read Agents; update Agent metadata; rotate and revoke credentials; delete and restore an Agent; issue a fresh credential; view, grant, revoke and replace direct Permissions; list credential-operation history.

## Acceptance evidence

- Follow the [Permission matrix](../permission-matrix.md) and [Agent integration guide](../../docs/agent-integration.md). Verify exact caller and target scope, explicit delegation, protected own grants, and approved metadata fields. Preserve the established authentication and credential boundaries.
- Prove durable outcomes, safe delivery and recovery, current authority after revocation or deletion, and fresh issuance without reviving an old credential on restore. Status and history must be bounded, authorized and free of credential material. Verify applicable audit and atomic confirmed assignment changes.
- Independent Review checks caller and target scope, credential boundaries, transaction, audit and compatibility. Independent QA uses synthetic Agents and delivery fixtures on applicable host paths. Run focused checks and the owning `./bin/build` for implementation changes. Record exact package and host revisions, reusable evidence and separately owned follow-ups on each TASK.
- Tool registration and MCP evidence belong to [TICKET-00079](00079-TICKET.md), including the MCP-only own-profile paths. No new Agent administration CLI or live disclosure scope is inferred.
- Private Mercure refresh is separate for the [Agents directory](../tasks/00350-TASK.md), [Agent detail](../tasks/00351-TASK.md), [direct grants panel](../tasks/00352-TASK.md), [one operation's status](../tasks/00353-TASK.md), and [operation history](../tasks/00354-TASK.md). No write action gets its own feed.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 63 | [TASK-00332](../tasks/00332-TASK.md) | Qualify and align provisioning an Agent | needs-triage |
| 64 | [TASK-00333](../tasks/00333-TASK.md) | Qualify and align checking one Agent credential operation | needs-triage |
| 65 | [TASK-00334](../tasks/00334-TASK.md) | Qualify and align authenticating an Agent request | needs-triage |
| 66 | [TASK-00335](../tasks/00335-TASK.md) | Qualify and align reading an Agent's own profile | needs-triage |
| 67 | [TASK-00336](../tasks/00336-TASK.md) | Qualify and align updating an Agent's own profile | needs-triage |
| 68 | [TASK-00337](../tasks/00337-TASK.md) | Qualify and align listing Agents | needs-triage |
| 69 | [TASK-00338](../tasks/00338-TASK.md) | Qualify and align reading one Agent | needs-triage |
| 70 | [TASK-00339](../tasks/00339-TASK.md) | Qualify and align updating Agent metadata | needs-triage |
| 71 | [TASK-00340](../tasks/00340-TASK.md) | Qualify and align rotating an Agent credential | needs-triage |
| 72 | [TASK-00341](../tasks/00341-TASK.md) | Qualify and align revoking an Agent credential | needs-triage |
| 73 | [TASK-00342](../tasks/00342-TASK.md) | Qualify and align deleting an Agent | needs-triage |
| 74 | [TASK-00343](../tasks/00343-TASK.md) | Qualify and align restoring an Agent | needs-triage |
| 75 | [TASK-00344](../tasks/00344-TASK.md) | Qualify and align issuing a fresh credential for a restored Agent | needs-triage |
| 76 | [TASK-00345](../tasks/00345-TASK.md) | Qualify and align viewing direct Agent grants | needs-triage |
| 77 | [TASK-00346](../tasks/00346-TASK.md) | Qualify and align granting a direct Agent Permission | needs-triage |
| 78 | [TASK-00347](../tasks/00347-TASK.md) | Qualify and align revoking a direct Agent Permission | needs-triage |
| 79 | [TASK-00348](../tasks/00348-TASK.md) | Qualify and align replacing direct Agent grants | needs-triage |
| 80 | [TASK-00349](../tasks/00349-TASK.md) | Qualify and align listing Agent credential-operation history | needs-triage |
