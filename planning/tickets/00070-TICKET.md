---
id: TICKET-00070
epic: EPIC-00022
title: Qualify viewing and revoking selected sessions
status: needs-triage
---

# Qualify viewing and revoking selected sessions

## Outcome

A User can see and revoke their own selected sessions. An authorized Super Admin can do the same for an exact other User without crossing the ownership boundary.

## Use cases

Planned TASK priorities 33–36: list own sessions; revoke an own session; list another User's sessions; revoke another User's session.

## Acceptance evidence

- Prove the distinct own and administrative [Permissions](../permission-matrix.md) and exact User/session targeting. Show that a denied, missing, or mismatched target cannot affect another session.
- Prove revocation takes effect through the real host authentication path and leaves other sessions intact. Verify safe read fields, refusal, concurrent state changes and applicable audit.
- Independent Review checks the API, Permission and transaction boundaries. Independent QA exercises each applicable host's actual HTTP and authentication paths using synthetic accounts and sessions. Run focused checks and the owning `./bin/build` for implementation changes. Record exact revisions, matching evidence and any linked host follow-ups on each TASK.
- Current-session refresh and sign-out remain in [TICKET-00069](00069-TICKET.md). [TASK-00298](../tasks/00298-TASK.md) and [TASK-00299](../tasks/00299-TASK.md) own Mercure qualification for the two views; the revoke actions do not add feeds.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 33 | [TASK-00294](../tasks/00294-TASK.md) | Qualify and align listing one's own active sessions | needs-triage |
| 34 | [TASK-00295](../tasks/00295-TASK.md) | Qualify and align revoking one's own other session | needs-triage |
| 35 | [TASK-00296](../tasks/00296-TASK.md) | Qualify and align listing another User's active sessions | needs-triage |
| 36 | [TASK-00297](../tasks/00297-TASK.md) | Qualify and align revoking another User's selected session | needs-triage |
