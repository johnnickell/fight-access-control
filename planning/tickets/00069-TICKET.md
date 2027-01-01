---
id: TICKET-00069
epic: EPIC-00022
title: Sign-in and self-service account changes
status: needs-triage
---

# Sign-in and self-service account changes

## Outcome

A User can establish and end their current session, see their own account, and recover or change their own credentials through the supported paths.

## Use cases

TASK priorities 21–32: sign in; refresh; sign out; view the current principal; view own profile; change password; request password reset; complete password reset; request email change; view the current email-change request; confirm email change; cancel email change.

## Acceptance evidence

- Match the [API baseline](../starter-api-and-adapters.md) for credential and cookie handling, safe failures, request validation and the difference between `/me` and the separately gated profile read.
- Prove current-session and exact-request boundaries, including stale requests, expiry, replay refusal, current-password checks where required, and the documented session effects of password reset. Do not expose account existence or credential material. Use the [delivery contract](../../docs/credential-delivery.md) for recovery, commit, and audit behavior.
- For each TASK, use independent Review against the package and API contract and independent QA of applicable host behavior with synthetic accounts. Run focused checks and the owning `./bin/build` when implementation inputs change.
- [TASK-00293](../tasks/00293-TASK.md) owns private Mercure updates for the current email-change view. Other use cases in this ticket do not add Mercure surfaces.
- Selected-session revocation belongs to [TICKET-00070](00070-TICKET.md). Super Admin–initiated recovery for another User belongs to [TICKET-00081](00081-TICKET.md). No operator password-reset resend or MCP recovery tool is added.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 21 | [TASK-00281](../tasks/00281-TASK.md) | Sign-in | needs-triage |
| 22 | [TASK-00282](../tasks/00282-TASK.md) | Current-session refresh | needs-triage |
| 23 | [TASK-00283](../tasks/00283-TASK.md) | Current-session sign-out | needs-triage |
| 24 | [TASK-00284](../tasks/00284-TASK.md) | Reading the current signed-in identity | needs-triage |
| 25 | [TASK-00285](../tasks/00285-TASK.md) | Viewing one's own profile | needs-triage |
| 26 | [TASK-00286](../tasks/00286-TASK.md) | Changing one's own password | needs-triage |
| 27 | [TASK-00287](../tasks/00287-TASK.md) | Requesting a password reset | needs-triage |
| 28 | [TASK-00288](../tasks/00288-TASK.md) | Completing a password reset | needs-triage |
| 29 | [TASK-00289](../tasks/00289-TASK.md) | Requesting an email change | needs-triage |
| 30 | [TASK-00290](../tasks/00290-TASK.md) | Viewing the current email-change request | needs-triage |
| 31 | [TASK-00291](../tasks/00291-TASK.md) | Confirming an email change | needs-triage |
| 32 | [TASK-00292](../tasks/00292-TASK.md) | Cancelling an email-change request | needs-triage |
