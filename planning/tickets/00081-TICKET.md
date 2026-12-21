---
id: TICKET-00081
epic: EPIC-00022
title: Let a Super Admin initiate email recovery for an existing User
status: needs-triage
---

# Let a Super Admin initiate email recovery for an existing User

## Outcome

A User who can no longer access the email address on their existing account can recover it without creating a second account. A Super Admin can initiate, but not complete, a change for that exact User.

## Agreed requirements

- Use a dedicated `SUPER_ADMIN_ONLY` Permission to initiate the request. Super Admin status alone, ordinary profile authority, and invitation or registration recovery authority do not authorize this operation. An authorized Super Admin may target another Super Admin under the same exact-target checks. Keep it out of Agent and MCP scope.
- The host owns proof of identity. For this deployment, a Super Admin who personally knows the User may rely on that relationship. Other applications can require their own out-of-band confirmation before allowing initiation. Do not claim AccessControl independently verified identity, ship a universal verification workflow, or treat control of the replacement inbox alone as proof of existing account ownership.
- The User proves control of the new address using a single-use confirmation. Keep the old address authoritative until confirmation commits. Mirror the host's self-service timing for security notices to the old address. Follow the [notification intent contract](../../docs/credential-delivery.md#atomic-email-change-notification-intent-unreleased): stage intent at the same applicable transition stages and deliver only from committed intent. Do not disclose the new address or send activation or recovery credentials in those notices. Access to the old inbox is not required.
- On successful confirmation, invalidate every session for the target User, on every device, including when the target is another Super Admin. Do not invalidate sessions on initiation alone or revoke the initiating admin's sessions merely because they initiated the request. Preserve the target User's ID and grants. Carry forward self-service password-reset invalidation on confirmation. Verify exact-target authorization, address conflicts, stale or superseded attempts, post-commit delivery, and attributable audit for initiation and completion. An administrator never receives the user's credential or sets their password through this operation.

## Use cases

- **128 — Initiation:** `POST /users/{userId}/email-change-requests` uses the dedicated `INITIATE_USER_EMAIL_CHANGE` Permission. The initiation TASK allocates its stable catalog ID once.
- **129 — Confirmation:** Reuse `POST /auth/email-change/confirm`. The User signs in with the new address and their unchanged password, or uses ordinary password reset at the verified new address. Confirmation does not create a session. No additional pending-request invalidation beyond the self-service contract is decided here.

## Verification

Independent Review checks host admission and attribution, one-use confirmation, and the transaction and compatibility boundaries. Independent QA exercises the actual host flow with synthetic accounts, including another Super Admin as target, an unreachable old inbox, and target sessions on multiple devices. Run focused checks and the owning `./bin/build` for implementation changes. Record exact package and host evidence or separately owned follow-ups.

[TICKET-00069](00069-TICKET.md) owns self-service email changes. This ticket does not authorize an administrative status screen, Mercure publication, direct database edits, a new account, or an automatic override of the host's verification policy.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 128 | [TASK-00404](../tasks/00404-TASK.md) | Qualify and align Super Admin initiation of a User email change | needs-triage |
| 129 | [TASK-00405](../tasks/00405-TASK.md) | Qualify and align confirmation of an admin-initiated email change | needs-triage |
