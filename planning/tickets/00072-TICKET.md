---
id: TICKET-00072
epic: EPIC-00022
title: Qualify Role and Permission administration
status: needs-triage
---

# Qualify Role and Permission administration

## Outcome

Authorized administrators can manage Role definitions, Role memberships and eligible Permission assignments without bypassing protected or managed authority.

## Use cases

Planned TASK priorities 42–59, in order:

- List, read, create, update and delete Roles.
- View a User's Roles; assign, remove and replace Role memberships; appoint a Super Admin through its distinct flow.
- List and read Permissions; create and delete custom Permissions.
- View, grant, revoke and replace a Role's Permission assignments.

## Acceptance evidence

- Prove the [Permission matrix](../permission-matrix.md) for directory, scoped management, and promotion authority, plus supported trusted CLI lookups. A scoped management read does not authorize a standalone directory.
- Prove protected memberships, atomic confirmed batches, refusal of ineligible grants or referenced deletions, separate metadata and grant writes, and applicable audit. Do not silently rename definitions, replace IDs or broaden stored authority.
- Managed catalog reconciliation belongs to [TICKET-00073](00073-TICKET.md); direct Agent grants belong to [TICKET-00074](00074-TICKET.md).

## Child Tasks

No Tasks recorded.
