# Task Board

This generated execution view preserves the portfolio. Individual Task records are canonical for scope,
dependencies, acceptance, and verification.

## What's Next?

First ready Task: [TASK-00251](00251-TASK.md) — Keep isolated PHP verification and cleanup outside the main mount.

## In Progress

No Tasks are currently in this state.

## Ready Frontier

| Order | TASK ID | Title | Parent TICKET | Status | Blocked by | PR |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | [TASK-00251](00251-TASK.md) | Keep isolated PHP verification and cleanup outside the main mount | — (standalone chore) | ready-for-agent | — |  |
| 2 | [TASK-00252](00252-TASK.md) | Adopt Fight Common v2.0.0 and audit AccessControl for v1.0.0 readiness | — (standalone chore) | ready-for-agent | — |  |

## Waiting

No Tasks are currently in this state.

## Needs Info

No Tasks are currently in this state.

## Human Action

No Tasks are currently in this state.

## Triage

No Tasks are currently in this state.

## Recently Done

| Order | TASK ID | Title | Parent TICKET | Status | Blocked by | PR |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | [TASK-00248](00248-TASK.md) | Qualify AccessControl contracts against the shared PHP rules | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/350 |
| 1 | [TASK-00249](00249-TASK.md) | Distinguish a wrong current password from lost authority | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/351 |
| 2 | [TASK-00250](00250-TASK.md) | Require caller revisions for custom Role Permission changes | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/352 |
| 527 | [TASK-00204](00204-TASK.md) | Remove obsolete Rector options | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/291 |
| 528 | [TASK-00205](00205-TASK.md) | Enforce the TokenSet credential handling contract | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/293 |
| 529 | [TASK-00206](00206-TASK.md) | Keep concurrent refreshes from revoking valid sessions | [TICKET-00059](../tickets/00059-TICKET.md) — Keep session refresh and password reset correct under concurrency | done | — | https://github.com/johnnickell/fight-access-control/pull/298 |
| 530 | [TASK-00207](00207-TASK.md) | Check reset-grant expiry after acquiring the recovery lock | [TICKET-00059](../tickets/00059-TICKET.md) — Keep session refresh and password reset correct under concurrency | done | — | https://github.com/johnnickell/fight-access-control/pull/299 |
| 531 | [TASK-00208](00208-TASK.md) | Enforce refresh credential uniqueness across sessions | [TICKET-00059](../tickets/00059-TICKET.md) — Keep session refresh and password reset correct under concurrency | done | — | https://github.com/johnnickell/fight-access-control/pull/300 |
| 532 | [TASK-00209](00209-TASK.md) | Verify the source of protected User permissions | [TICKET-00060](../tickets/00060-TICKET.md) — Resolve User permissions safely and report admission failures accurately | done | — | https://github.com/johnnickell/fight-access-control/pull/301 |
| 533 | [TASK-00210](00210-TASK.md) | Report Permission provider failures as faults, not denials | [TICKET-00060](../tickets/00060-TICKET.md) — Resolve User permissions safely and report admission failures accurately | done | — | https://github.com/johnnickell/fight-access-control/pull/303 |
| 534 | [TASK-00211](00211-TASK.md) | Batch testing Permission lookups for a Feature page | [TICKET-00061](../tickets/00061-TICKET.md) — Load testing Permissions once per Feature page | done | — | https://github.com/johnnickell/fight-access-control/pull/307 |
| 535 | [TASK-00212](00212-TASK.md) | Make build evidence writes and Docker teardown recover from interruption | [TICKET-00062](../tickets/00062-TICKET.md) — Keep package builds reusable and recoverable | done | — | https://github.com/johnnickell/fight-access-control/pull/305 |
| 536 | [TASK-00213](00213-TASK.md) | Keep generated docs previews out of the package build fingerprint | [TICKET-00062](../tickets/00062-TICKET.md) — Keep package builds reusable and recoverable | done | — | https://github.com/johnnickell/fight-access-control/pull/304 |
| 537 | [TASK-00214](00214-TASK.md) | Refuse certification when checkout cleanliness cannot be verified | [TICKET-00063](../tickets/00063-TICKET.md) — Make release certification evidence trustworthy without repeating checks | done | — | https://github.com/johnnickell/fight-access-control/pull/306 |
| 538 | [TASK-00215](00215-TASK.md) | Certify one fresh build and record its resolved dependencies | [TICKET-00063](../tickets/00063-TICKET.md) — Make release certification evidence trustworthy without repeating checks | done | — | https://github.com/johnnickell/fight-access-control/pull/308 |
| 539 | [TASK-00216](00216-TASK.md) | Avoid Docker startup for local planning validation | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/297 |
| 540 | [TASK-00217](00217-TASK.md) | Stop repeating Docker setup for focused PHP commands | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/311 |
| 541 | [TASK-00218](00218-TASK.md) | Run the build evidence worker on supported host PHP | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/312 |
| 542 | [TASK-00219](00219-TASK.md) | Run planning once per build and batch PHP lint | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/310 |
| 543 | [TASK-00220](00220-TASK.md) | Enforce credential retention before the first delivery claim | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/315 |
| 544 | [TASK-00221](00221-TASK.md) | Measure Agent delivery deadlines in elapsed seconds | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/316 |
| 545 | [TASK-00222](00222-TASK.md) | Use the same write order for activation and registration recovery | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/314 |
| 546 | [TASK-00223](00223-TASK.md) | Report email-change cleanup contention as a state conflict | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/318 |
| 547 | [TASK-00224](00224-TASK.md) | Keep the generated docs environment out of the build fingerprint | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/319 |
| 548 | [TASK-00225](00225-TASK.md) | Handle a rejected refresh replacement without reporting lost history | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/320 |
| 549 | [TASK-00226](00226-TASK.md) | Reuse testing-permission reads within feature preparation | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/321 |
| 550 | [TASK-00227](00227-TASK.md) | Clear Symfony authentication context on failed dispatches | [TICKET-00051](../tickets/archive/00051-TICKET.md) — Enforce portable Permission declarations across five frameworks | done | — | https://github.com/johnnickell/fight-access-control/pull/324 |
| 551 | [TASK-00228](00228-TASK.md) | Check credential expiry after reading authoritative state | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/326 |
| 552 | [TASK-00229](00229-TASK.md) | Check worker authorization before claiming Agent delivery | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/325 |
| 553 | [TASK-00230](00230-TASK.md) | Treat concurrent email-change cancellation as a no-op during expiry | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/329 |
| 554 | [TASK-00231](00231-TASK.md) | Validate refresh credential history in one pass | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/327 |
| 555 | [TASK-00232](00232-TASK.md) | Release completed CodeIgniter requests in long-running workers | [TICKET-00050](../tickets/archive/00050-TICKET.md) — Enforce Feature admission across five frameworks | done | — | https://github.com/johnnickell/fight-access-control/pull/328 |
| 556 | [TASK-00233](00233-TASK.md) | Reject duplicate Permission definitions in Feature pages | [TICKET-00061](../tickets/00061-TICKET.md) — Load testing Permissions once per Feature page | done | — | https://github.com/johnnickell/fight-access-control/pull/331 |
| 557 | [TASK-00234](00234-TASK.md) | Keep token lifetime settings immutable | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/332 |
| 558 | [TASK-00235](00235-TASK.md) | Remove redundant checks from managed Permission retirement | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/330 |
| 559 | [TASK-00236](00236-TASK.md) | Consolidate repeated native HTTP test cases | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/334 |
| 560 | [TASK-00237](00237-TASK.md) | Remove the no-coverage fallback from bin/quality | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/335 |
| 561 | [TASK-00238](00238-TASK.md) | Skip unused baseline setup in contract inventory qualification | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/336 |
| 562 | [TASK-00239](00239-TASK.md) | Prevent overlapping managed-policy applies from leaving a mixed policy | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/340 |
| 563 | [TASK-00240](00240-TASK.md) | Keep already-matching managed permissions unchanged | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/338 |
| 564 | [TASK-00241](00241-TASK.md) | Recheck human credential delivery claims before sending mail | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/339 |
| 565 | [TASK-00242](00242-TASK.md) | Release the build lock after a confirmed quality-check failure | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/343 |
| 566 | [TASK-00243](00243-TASK.md) | Handle CRLF changelog headings during release certification | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/342 |
| 567 | [TASK-00244](00244-TASK.md) | Verify the complete credential grant before recording delivery | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/344 |
| 568 | [TASK-00245](00245-TASK.md) | Remove duplicate steps from the local build setup guide | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/341 |
| 569 | [TASK-00246](00246-TASK.md) | Use the first compatible PHP runtime for planning and archive | [TICKET-00064](../tickets/00064-TICKET.md) — Choose the first compatible PHP runtime for planning and archive | done | — | https://github.com/johnnickell/fight-access-control/pull/346 |
| 570 | [TASK-00247](00247-TASK.md) | Mark User principal resolver wiring as supported | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/348 |
