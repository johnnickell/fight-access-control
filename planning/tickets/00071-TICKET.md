---
id: TICKET-00071
epic: EPIC-00022
title: Qualify the Users directory and account lifecycle administration
status: needs-triage
---

# Qualify the Users directory and account lifecycle administration

## Outcome

An authorized Super Admin can find an exact User and perform supported account-state changes without bypassing protected User rules.

## Use cases

Planned TASK priorities 36–41: list Users; read a User; enable; disable; delete; restore.

## Acceptance evidence

- Verify bounded directory reads, safe details, exact-target authorization and the separate scope of trusted local CLI lookup under the [Permission matrix](../permission-matrix.md).
- Prove each supported state transition, refusal of ineligible changes, the distinct restrictions for Super Admins, and relevant session, audit and lifecycle effects. Do not invent a last-admin guarantee or use bootstrap as administrative recovery.
- Do not bundle invitations, session management or Role changes. Any private Users-view notification is a separate decision under [TICKET-00080](00080-TICKET.md).

## Child Tasks

No Tasks recorded.
