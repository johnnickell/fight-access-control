---
id: TICKET-00060
epic: EPIC-00020
title: Resolve User permissions safely and report admission failures accurately
status: done
---
# Resolve User permissions safely and report admission failures accurately

## Problem and Outcome

Cover audit findings #2 and #7 in [EPIC-00020](../epics/00020-EPIC.md). A request must not gain protected Permissions from an ordinary Role, and a dependency failure must not look like an intentional access denial.

## Use Cases and Contracts

- When resolving a User's current authority, validate the Role that supplied each protected Permission against the authoritative managed Super Admin Role. Reject inconsistent Role and Permission data, including inconsistent reads during policy changes, before returning a principal.
- When a dependency fails during request authority resolution, preserve the distinction between operational failure, known authentication refusal, and deliberate Permission denial. Protected work must not run after a failed resolution.
- This is a request-time read and admission change. No new Commands, Queries, Events, permission definitions, or state writes are needed.

## Sequencing and Exclusions

Prioritize with TICKET-00059; neither blocks the other. Preserve [Permission eligibility and request-time authorization](../adr/0010-permission-eligibility-and-caller-authorization.md). Do not change Role policy, add an authorization layer, or hold permissions through unrelated work.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 532 | [TASK-00209](../tasks/00209-TASK.md) | Verify the source of protected User permissions | done |
| 533 | [TASK-00210](../tasks/00210-TASK.md) | Report Permission provider failures as faults, not denials | done |
## Acceptance Evidence

- [x] A consistent Super Admin snapshot resolves; an inconsistent protected membership does not produce usable authority. See [TASK-00209](../tasks/00209-TASK.md#acceptance-and-closeout).
- [x] A dependency throwing the same exception type as the gate's denial is reported as a fault, not a deliberate refusal. Existing authentication refusals and intentional denials still work, and protected work does not proceed. See [TASK-00210](../tasks/00210-TASK.md#acceptance-and-closeout).
