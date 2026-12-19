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

Planned TASK priorities 32–35: list own sessions; revoke an own session; list another User's sessions; revoke another User's session.

## Acceptance evidence

- Prove the distinct own and administrative [Permissions](../permission-matrix.md) and exact User/session targeting. Show that a denied, missing, or mismatched target cannot affect another session.
- Prove revocation takes effect through the real host authentication path and leaves other sessions intact. Verify safe read fields, refusal, concurrent state changes and applicable audit.
- Current-session refresh and sign-out remain in [TICKET-00069](00069-TICKET.md).

## Child Tasks

No Tasks recorded.
