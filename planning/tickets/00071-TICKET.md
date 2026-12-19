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

Planned TASK priorities 37–42: list Users; read a User; enable; disable; delete; restore.

## Acceptance evidence

- Verify bounded directory reads, safe details, exact-target authorization and the separate scope of trusted local CLI lookup under the [Permission matrix](../permission-matrix.md).
- Prove each supported state transition, refusal of ineligible changes, the distinct restrictions for Super Admins, and relevant session, audit and lifecycle effects. Do not invent a last-admin guarantee or use bootstrap as administrative recovery.
- Independent Review checks authorization, lifecycle rules and transaction boundaries. Independent QA exercises applicable host paths with synthetic accounts. Run focused checks and the owning `./bin/build` for implementation changes. Record the exact package and host revisions, matching evidence or linked follow-ups on each TASK.
- Do not bundle invitations, session management or Role changes. [TASK-00306](../tasks/00306-TASK.md) and [TASK-00307](../tasks/00307-TASK.md) own private Mercure refresh for the directory and detail views, respectively.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 37 | [TASK-00300](../tasks/00300-TASK.md) | Qualify and align listing Users | needs-triage |
| 38 | [TASK-00301](../tasks/00301-TASK.md) | Qualify and align reading one User administratively | needs-triage |
| 39 | [TASK-00302](../tasks/00302-TASK.md) | Qualify and align enabling a User | needs-triage |
| 40 | [TASK-00303](../tasks/00303-TASK.md) | Qualify and align disabling a User | needs-triage |
| 41 | [TASK-00304](../tasks/00304-TASK.md) | Qualify and align deleting a User | needs-triage |
| 42 | [TASK-00305](../tasks/00305-TASK.md) | Qualify and align restoring a User | needs-triage |
