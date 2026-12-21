---
id: TICKET-00068
epic: EPIC-00022
title: Qualify self-registration and pending-registration recovery
status: needs-triage
---

# Qualify self-registration and pending-registration recovery

## Outcome

A visitor can register without disclosing whether an address is already claimed. An authorized operator can recover an exact pending self-registration without gaining access to ordinary invitations or the Users directory.

## Use cases

Planned TASK priorities 17–20: self-register; list pending registrations; correct a pending registration address; reissue activation for a pending registration.

## Acceptance evidence

- Match the [API baseline](../starter-api-and-adapters.md) and [Permission matrix](../permission-matrix.md): email-only registration, indistinguishable accepted responses, no duplicate send, and scoped `RECOVER_USER_REGISTRATIONS` authority.
- Prove bounded listing, exact-generation recovery, atomic replacement where required, and refusal of stale or unrelated requests. Verify committed delivery, safe responses and applicable audit using the [credential delivery contract](../../docs/credential-delivery.md).
- Reuse activation evidence from [TICKET-00067](00067-TICKET.md). Do not redefine activation or ordinary invitation recovery. MCP qualification belongs to [TICKET-00079](00079-TICKET.md). [TASK-00280](../tasks/00280-TASK.md) owns private Mercure updates for the pending registration list.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 17 | [TASK-00275](../tasks/00275-TASK.md) | Qualify and align public self-registration | needs-triage |
| 18 | [TASK-00276](../tasks/00276-TASK.md) | Qualify and align listing pending self-registrations | needs-triage |
| 19 | [TASK-00277](../tasks/00277-TASK.md) | Qualify and align correcting a pending registration address | needs-triage |
| 20 | [TASK-00278](../tasks/00278-TASK.md) | Qualify and align reissuing expired registration activation | needs-triage |
