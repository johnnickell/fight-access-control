---
id: TICKET-00067
epic: EPIC-00022
title: Bring invitations and account activation up to the AccessControl baseline
status: needs-triage
---

# Bring invitations and account activation up to the AccessControl baseline

## Outcome

An authorized inviter can issue an ordinary invitation, check delivery, and recover the exact pending invitation without creating another User or exposing credential material. The recipient can activate once and start a session. Each use case has its own TASK even if it already conforms and needs only evidence.

## Standards and evidence

- Apply the [starter engineering and API baseline](../starter-api-and-adapters.md), [Permission matrix](../permission-matrix.md), and [credential delivery contract](../../docs/credential-delivery.md). The approved target and the current package can differ; record the mismatch rather than passing it off as implemented. Apply the [compatibility ADR](../adr/0012-v1-compatibility-contract.md) before changing a public contract.
- For each TASK, trace the package and the actual supported host paths: native entry and input, application handling, exact authority and target, persistence and transaction, response or recovery, and relevant audit and events. Use Symfony as the first host reference. Record each applicable host's revision, framework and PostgreSQL configuration, and whether the use case is proven, needs follow-up, or is out of scope. Do not count an unverified surface as a pass.
- The AccessControl TASK owns the cross-host evidence and links, not another repository's changes. Reuse current host evidence where it proves the same contract. When a host needs changes or standalone qualification, link a separately planned TASK in that repository once it exists. That host TASK owns its PR, Review and QA. Keep unresolved host gaps visible; this batch creates AccessControl records only.
- Check success, refusal and relevant recovery using synthetic accounts. Reuse matching evidence, document exceptions, and make the smallest standards repair where needed. An evidence-only closeout still requires independent assessment. Keep package and host build evidence separate.
- HTTP is part of the relevant use case. Qualify eligible MCP tools in separate follow-ups, not by widening an HTTP Permission. [TASK-00279](../tasks/00279-TASK.md) owns private Mercure refresh of invitation status views. The core use cases do not publish directly to Mercure.

[TASK-00403](../tasks/00403-TASK.md) adds the bounded pending ordinary invitation list under the Super Admin `MANAGE_USER_INVITATIONS` scope. It does not widen exact-record delivery authority. The list is the authoritative refetch for the directory Mercure view.

Bootstrap cutover and self-registration are separate. Keep the [local-only bootstrap recovery rules](00066-TICKET.md) distinct from ordinary invitation administration. No release, deployment, stored authority migration, or MySQL data work is included.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 11 | [TASK-00269](../tasks/00269-TASK.md) | Qualify and align inviting an ordinary User | needs-triage |
| 12 | [TASK-00270](../tasks/00270-TASK.md) | Qualify and align inspecting invitation delivery | needs-triage |
| 13 | [TASK-00271](../tasks/00271-TASK.md) | Qualify and align retrying invitation delivery | needs-triage |
| 14 | [TASK-00272](../tasks/00272-TASK.md) | Qualify and align resending an invitation | needs-triage |
| 15 | [TASK-00273](../tasks/00273-TASK.md) | Qualify and align correcting an invitation address | needs-triage |
| 16 | [TASK-00274](../tasks/00274-TASK.md) | Qualify and align activating an account | needs-triage |
| 127 | [TASK-00403](../tasks/00403-TASK.md) | Qualify and align listing pending ordinary invitations | needs-triage |
