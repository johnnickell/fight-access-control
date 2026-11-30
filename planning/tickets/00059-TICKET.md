---
id: TICKET-00059
epic: EPIC-00020
title: Keep session refresh and password reset correct under concurrency
status: ready-for-agent
---
# Keep session refresh and password reset correct under concurrency

## Problem and Outcome

Cover audit findings #1, #3, and #6 in [EPIC-00020](../epics/00020-EPIC.md). Users should remain signed in when their tabs refresh together, expired reset grants must not change account state, and a refresh credential must identify at most one session.

## Use Cases and Contracts

- A User refreshes while a competing request rotates the same session. Classify the previous credential against the observed state both when the replacement is visible on lookup and when a competing write wins. A benign overlap returns the existing secret-free conflict without revocation or tokens. Terminal replay retains its existing revocation and refusal behavior.
- A User submits a password reset that waits for the recovery fence. Judge expiry after acquiring that fence and reading the latest grant. An expired grant must not be consumed, change the password, revoke sessions, or produce successful completion evidence.
- A consumer repository inserts or rotates a session. Enforce digest uniqueness atomically against other sessions' current and retained used credentials. A duplicate must not create ambiguous lookup authority or partially commit a coupled User change. Document the storage obligation.
- Keep the [synchronous authentication contract](../../docs/user-authentication.md): no new serializable Commands or Queries for secrets, no new permissions or Events, and no change to existing audit, rollback or publication rules.

## Sequencing and Exclusions

Prioritize with TICKET-00060; neither blocks the other. Document browser retry after the winning cookie update. No half-life rotation, tokens issued from a previous credential, lost-response recovery, or consumer browser/database changes or qualification.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 529 | [TASK-00206](../tasks/00206-TASK.md) | Keep concurrent refreshes from revoking valid sessions | ready-for-agent |
| 530 | [TASK-00207](../tasks/00207-TASK.md) | Check reset-grant expiry after acquiring the recovery lock | ready-for-agent |
| 531 | [TASK-00208](../tasks/00208-TASK.md) | Enforce refresh credential uniqueness across sessions | ready-for-agent |
## Acceptance Evidence

- [ ] Focused regression checks cover both concurrent refresh orderings, retain terminal replay behavior, and prove an expired reset makes no successful state change.
- [ ] Shared repository conformance covers cross-session reuse on insertion and rotation, including reuse of retained history.
- [ ] Consumer guidance states the digest uniqueness obligation and how to handle a refresh conflict without signing out.
