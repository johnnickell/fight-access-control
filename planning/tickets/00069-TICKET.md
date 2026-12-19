---
id: TICKET-00069
epic: EPIC-00022
title: Qualify sign-in and self-service account changes
status: needs-triage
---

# Qualify sign-in and self-service account changes

## Outcome

A User can establish and end their current session, see their own account, and recover or change their own credentials through the supported paths.

## Use cases

Planned TASK priorities 21–31: sign in; refresh; sign out; view the current principal; view own profile; change password; request password reset; complete password reset; request email change; confirm email change; cancel email change.

## Acceptance evidence

- Match the [API baseline](../starter-api-and-adapters.md) for credential and cookie handling, safe failures, request validation and the difference between `/me` and the separately gated profile read.
- Prove current-session and exact-request boundaries, including concurrency, expiry, replay refusal, current-password checks where required, and the documented session effects of password reset. Do not expose account existence or credential material. Use the [delivery contract](../../docs/credential-delivery.md) for recovery, commit, and audit behavior.
- Selected-session revocation belongs to [TICKET-00070](00070-TICKET.md). Super Admin–initiated recovery for another User belongs to [TICKET-00081](00081-TICKET.md). No operator password-reset resend or MCP recovery tool is added.

## Child Tasks

No Tasks recorded.
