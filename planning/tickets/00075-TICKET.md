---
id: TICKET-00075
epic: EPIC-00022
title: Qualify Feature administration, deployment and admission
status: needs-triage
---

# Qualify Feature administration, deployment and admission

## Outcome

Authorized callers manage Feature flags. Operators can prepare and validate a deployment, and hosts enforce availability independently from Permission to use the underlying operation.

## Use cases

TASK priorities 81–89: list, read and create Features; change status; change Permission binding; delete; provision declared Features; validate a deployment candidate; enforce Feature availability.

## Acceptance evidence

- Follow the [Permission matrix](../permission-matrix.md) and [Feature availability contract](../../docs/feature-availability.md). Verify eligible binding, precise scope, safe responses, deletion and applicable audit. A binding change never grants authority.
- Prove provisioning creates only missing flags as `off` and validation does not write. Verify missing and invalid catalog entries and a valid `off` candidate. Keep these operator capabilities local CLI only.
- Prove the approved framework admission combinations and refusal behavior without claiming an unqualified adapter. Tool registration belongs to [TICKET-00079](00079-TICKET.md).
- Independent Review checks authorization, reference and transaction rules, audit, and supported adapter contracts. Independent QA checks applicable host APIs, native CLI and registered admission using synthetic flags and Permissions. Run focused checks and the owning `./bin/build` for implementation changes. Record exact package and host revisions, matching evidence and separately owned follow-ups on each TASK.
- Private Mercure refresh is separate for the [Features directory](../tasks/00364-TASK.md) and [Feature detail](../tasks/00365-TASK.md). Write actions and deployment commands do not get their own feeds.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 81 | [TASK-00355](../tasks/00355-TASK.md) | Qualify and align listing Features | needs-triage |
| 82 | [TASK-00356](../tasks/00356-TASK.md) | Qualify and align reading one Feature | needs-triage |
| 83 | [TASK-00357](../tasks/00357-TASK.md) | Qualify and align creating a Feature | needs-triage |
| 84 | [TASK-00358](../tasks/00358-TASK.md) | Qualify and align changing Feature status | needs-triage |
| 85 | [TASK-00359](../tasks/00359-TASK.md) | Qualify and align changing a Feature's Permission binding | needs-triage |
| 86 | [TASK-00360](../tasks/00360-TASK.md) | Qualify and align deleting a Feature | needs-triage |
| 87 | [TASK-00361](../tasks/00361-TASK.md) | Qualify and align provisioning declared Features | needs-triage |
| 88 | [TASK-00362](../tasks/00362-TASK.md) | Qualify and align validating a Feature deployment candidate | needs-triage |
| 89 | [TASK-00363](../tasks/00363-TASK.md) | Qualify and align enforcing Feature availability | needs-triage |
