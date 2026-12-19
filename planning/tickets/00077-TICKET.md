---
id: TICKET-00077
epic: EPIC-00022
title: Qualify credential delivery workers and maintenance operations
status: needs-triage
---

# Qualify credential delivery workers and maintenance operations

## Outcome

Host workers and schedulers deliver and recover eligible committed credential work without depending on a successful queue wake-up or an application User's authority.

## Use cases

- Priorities 93–100: [human credential delivery](../../docs/credential-delivery.md), recovery of due work, expired-work discovery, and [expiry](../../docs/credential-expiry.md) for invitation, reset and email-change operations.
- Priorities 101–108: [Agent protected delivery](../../docs/agent-credential-delivery.md), due discovery and [restart recovery](../../docs/agent-delivery-recovery.md), and [maintenance](../../docs/agent-delivery-maintenance.md): listing, key-reference counting, rewrap, expiry and sink cleanup.

Do not create one TASK per queue adapter. Restart recovery depends on qualified Agent delivery and due discovery; the other slices can be verified with seeded work.

## Acceptance evidence

- Verify narrow System authority, exact work claiming, transaction and provider-call boundaries, lost wake-ups, retries, lease takeover, expiry and secret-free diagnostics. Do not claim exactly-once external delivery.
- Verify the [starter runtime baseline](../starter-api-and-adapters.md#starter-background-runtime) through actual host scheduling and worker configuration. Reuse evidence from the originating use case where it already proves this runtime contract.
- Independent Review checks actual worker authority, exact committed state, transaction and provider or sink boundaries, and protected diagnostics. Independent QA exercises applicable host scheduling and persistence, missed wake-ups, races and relevant recovery with synthetic fixtures. Run focused checks and the owning `./bin/build` for implementation changes. Record exact host and package evidence or linked follow-ups.
- Keep manual user/operator requests with their originating use cases. No new transport, broker, UI, key-destruction action or realtime publication is required by this ticket.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 93 | [TASK-00369](../tasks/00369-TASK.md) | Qualify and align delivering an invitation or activation email | needs-triage |
| 94 | [TASK-00370](../tasks/00370-TASK.md) | Qualify and align delivering a password-reset email | needs-triage |
| 95 | [TASK-00371](../tasks/00371-TASK.md) | Qualify and align delivering an email-change confirmation | needs-triage |
| 96 | [TASK-00372](../tasks/00372-TASK.md) | Qualify and align discovering and resuming due human credential deliveries | needs-triage |
| 97 | [TASK-00373](../tasks/00373-TASK.md) | Qualify and align finding expired human credential work | needs-triage |
| 98 | [TASK-00374](../tasks/00374-TASK.md) | Qualify and align expiring invitation delivery | needs-triage |
| 99 | [TASK-00375](../tasks/00375-TASK.md) | Qualify and align expiring password-reset delivery | needs-triage |
| 100 | [TASK-00376](../tasks/00376-TASK.md) | Qualify and align expiring an email-change request | needs-triage |
| 101 | [TASK-00377](../tasks/00377-TASK.md) | Qualify and align delivering an Agent credential to its protected destination | needs-triage |
| 102 | [TASK-00378](../tasks/00378-TASK.md) | Qualify and align finding due Agent deliveries | needs-triage |
| 103 | [TASK-00379](../tasks/00379-TASK.md) | Qualify and align resuming Agent delivery after interruption | needs-triage |
| 104 | [TASK-00380](../tasks/00380-TASK.md) | Qualify and align listing Agent delivery maintenance work | needs-triage |
| 105 | [TASK-00381](../tasks/00381-TASK.md) | Qualify and align counting Agent delivery key references | needs-triage |
| 106 | [TASK-00382](../tasks/00382-TASK.md) | Qualify and align rewrapping retained Agent delivery material | needs-triage |
| 107 | [TASK-00383](../tasks/00383-TASK.md) | Qualify and align expiring retained Agent delivery material | needs-triage |
| 108 | [TASK-00384](../tasks/00384-TASK.md) | Qualify and align cleaning terminal Agent sink material | needs-triage |
