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

TASK priorities 43–60, in order:

- List, read, create, update and delete Roles.
- View a User's Roles; assign, remove and replace Role memberships; appoint a Super Admin through its distinct flow.
- List and read Permissions; create and delete custom Permissions.
- View, grant, revoke and replace a Role's Permission assignments.

## Acceptance evidence

- Prove the [Permission matrix](../permission-matrix.md) for directory, scoped management, and promotion authority, plus supported trusted CLI lookups. A scoped management read does not authorize a standalone directory.
- Prove protected memberships, atomic confirmed batches, refusal of ineligible grants or referenced deletions, separate metadata and grant writes, and applicable audit. Do not silently rename definitions, replace IDs or broaden stored authority.
- Independent Review checks admission, exact target, revisions, transaction, audit and compatibility. Independent QA checks success, denial and applicable stale-write and rollback behavior through the host path. Run focused checks and the owning `./bin/build` for implementation changes. Record exact package and host revisions, matching evidence, and separately owned follow-ups on each TASK.
- Managed catalog reconciliation belongs to [TICKET-00073](00073-TICKET.md); direct Agent grants belong to [TICKET-00074](00074-TICKET.md).
- Private Mercure refresh is separate for the [Roles directory](../tasks/00326-TASK.md), [Permissions directory](../tasks/00327-TASK.md), [User Roles panel](../tasks/00328-TASK.md), and [Role Permissions panel](../tasks/00329-TASK.md). Standalone detail views do not inherit a directory subscription. No write action gets its own feed.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 43 | [TASK-00308](../tasks/00308-TASK.md) | Qualify and align listing Roles | needs-triage |
| 44 | [TASK-00309](../tasks/00309-TASK.md) | Qualify and align reading one Role | needs-triage |
| 45 | [TASK-00310](../tasks/00310-TASK.md) | Qualify and align creating a custom Role | needs-triage |
| 46 | [TASK-00311](../tasks/00311-TASK.md) | Qualify and align updating custom Role metadata | needs-triage |
| 47 | [TASK-00312](../tasks/00312-TASK.md) | Qualify and align deleting a custom Role | needs-triage |
| 48 | [TASK-00313](../tasks/00313-TASK.md) | Qualify and align viewing a User's Role assignments | needs-triage |
| 49 | [TASK-00314](../tasks/00314-TASK.md) | Qualify and align assigning an ordinary Role | needs-triage |
| 50 | [TASK-00315](../tasks/00315-TASK.md) | Qualify and align removing an ordinary Role | needs-triage |
| 51 | [TASK-00316](../tasks/00316-TASK.md) | Qualify and align replacing a User's Role assignments | needs-triage |
| 52 | [TASK-00317](../tasks/00317-TASK.md) | Qualify and align appointing a Super Admin | needs-triage |
| 53 | [TASK-00318](../tasks/00318-TASK.md) | Qualify and align listing Permissions | needs-triage |
| 54 | [TASK-00319](../tasks/00319-TASK.md) | Qualify and align reading a Permission definition | needs-triage |
| 55 | [TASK-00320](../tasks/00320-TASK.md) | Qualify and align creating a custom Permission | needs-triage |
| 56 | [TASK-00321](../tasks/00321-TASK.md) | Qualify and align deleting a custom Permission | needs-triage |
| 57 | [TASK-00322](../tasks/00322-TASK.md) | Qualify and align viewing a Role's Permission assignments | needs-triage |
| 58 | [TASK-00323](../tasks/00323-TASK.md) | Qualify and align granting a Permission to a Role | needs-triage |
| 59 | [TASK-00324](../tasks/00324-TASK.md) | Qualify and align revoking a Permission from a Role | needs-triage |
| 60 | [TASK-00325](../tasks/00325-TASK.md) | Qualify and align replacing a Role's Permission assignments | needs-triage |
