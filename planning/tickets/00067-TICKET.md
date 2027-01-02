---
id: TICKET-00067
epic: EPIC-00022
title: Bring invitations and account activation up to the AccessControl baseline
status: needs-triage
---

# Bring invitations and account activation up to the AccessControl baseline

## Outcome

An authorized inviter can issue an ordinary invitation, check delivery, and recover the exact pending invitation without creating another User or exposing credential material. The recipient can activate once and start a session. Create work only for missing behavior.

## Standards and evidence

- Apply the [starter engineering and API baseline](../starter-api-and-adapters.md), [Permission matrix](../permission-matrix.md), and [credential delivery contract](../../docs/credential-delivery.md). The approved target and the current package can differ; record the mismatch rather than passing it off as implemented. Apply the [compatibility ADR](../adr/0012-v1-compatibility-contract.md) before changing a public contract.
- Check permission, input, persistence, delivery, audit and recovery where the implementation changes them.
- Fix shared behavior here. A host with a concrete gap owns its adapter change and tests.
- Check success, refusal and relevant recovery using synthetic accounts. Reuse matching evidence, document exceptions, and make the smallest standards repair where needed. Keep package and host build evidence separate.
- HTTP is part of the relevant use case. Implement approved MCP tools within their granted scope, not by widening an HTTP Permission. [TASK-00279](../tasks/00279-TASK.md) owns private Mercure refresh of invitation status views. The core use cases do not publish directly to Mercure.

[TASK-00403](../tasks/00403-TASK.md) adds the bounded pending ordinary invitation list under the Super Admin `MANAGE_USER_INVITATIONS` scope. It does not widen exact-record delivery authority. The list is the authoritative refetch for the directory Mercure view.

Bootstrap cutover and self-registration are separate. Keep the [local-only bootstrap recovery rules](archive/00066-TICKET.md) distinct from ordinary invitation administration. No release, deployment, stored authority migration, or MySQL data work is included.

## Ordinary invitation evidence boundary

[TASK-00269](../tasks/00269-TASK.md) changes the package transaction and documents
[starter composition](../../docs/user-lifecycle-contracts.md#ordinary-invitation-composition). Package proof
covers the managed baseline assignment, required audit, atomic rollback, original-ID correlation during
uncertainty, and recoverable delivery after commit. Exact revision and gate evidence belong to the private
TASK run; package verification does not qualify `POST /invitations` in a starter.

Each applicable host owner still needs to prove live `INVITE_USERS` admission and email-only validation,
single dispatch without follow-up writes or audit lookup, the real persistence fence and audit transaction,
safe original-ID recovery after uncertain outcomes, and post-commit delivery. Record those results separately;
no host qualification, MCP qualification or realtime behavior is established here.

## Ordinary invitation downstream adoption

[TASK-00269](../tasks/00269-TASK.md) is the package prerequisite. Inspection found gaps in all six hosts and the Fight Systems catalog. The planning PRs below were published ready for review, and their planning worktrees were retired. This is planning evidence, not adoption or merge evidence.

| Project | Gap and owning TASK | Planning PR |
| --- | --- | --- |
| `fight-agent-os` | Adapt existing issuance: [TASK-00899](https://github.com/johnnickell/fight-agent-os/blob/53ec5a935f21c13b96cfd0f5af04bf00fb79f9d6/planning/tasks/00899-TASK.md) | [#700](https://github.com/johnnickell/fight-agent-os/pull/700) |
| `project-symfony` | Adapt existing issuance: [TASK-00053](https://github.com/johnnickell/project-symfony/blob/6ddecfb72a0a8457a431626159259541c66bc196/planning/tasks/00053-TASK.md) | [#127](https://github.com/johnnickell/project-symfony/pull/127) |
| `project-laravel` | Add the ordinary issuance route: [TASK-00055](https://github.com/johnnickell/project-laravel/blob/0bc08e81766678ee2fcf974c87dc4e3929504e27/planning/tasks/00055-TASK.md) | [#101](https://github.com/johnnickell/project-laravel/pull/101) |
| `project-codeigniter` | Add the ordinary issuance route and support ordinary Role assignments on insert: [TASK-00054](https://github.com/johnnickell/project-codeigniter/blob/7a4d3f5d84d66a415fdddc440481314f02dde25b/planning/tasks/00054-TASK.md) | [#99](https://github.com/johnnickell/project-codeigniter/pull/99) |
| `project-slim` | Add the ordinary issuance route: [TASK-00074](https://github.com/johnnickell/project-slim/blob/4a2173a5d6e43ade9032d020eecc91ce6e6a16f0/planning/tasks/00074-TASK.md) | [#111](https://github.com/johnnickell/project-slim/pull/111) |
| `project-yii` | Add the ordinary issuance route: [TASK-00058](https://github.com/johnnickell/project-yii/blob/068d95cd96aa23ccedb893233703c852184c16e0/planning/tasks/00058-TASK.md) | [#91](https://github.com/johnnickell/project-yii/pull/91) |
| `fight-systems` | Extend EventCatalog beyond first-admin bootstrap: [TASK-00011](https://github.com/johnnickell/fight-systems/blob/d6b5ca9a282ad2050c6ce27827b459ac022de2f0/planning/tasks/00011-TASK.md) | [#29](https://github.com/johnnickell/fight-systems/pull/29) |

[AccessControl v0.14.0](../../docs/release-0.14.0.md) is available from Packagist and includes [PR #412](https://github.com/johnnickell/fight-access-control/pull/412); `v0.13.0` is insufficient. This satisfies the package availability prerequisite, not host implementation or qualification. Fight Systems can document the tagged package behavior without waiting for host adoption.

After all six hosts adopt ordinary invitations, run `$compare` on their route admission, single dispatch, original-ID recovery and post-commit delivery. Record the compared revisions, concrete differences and any justified exceptions here.

## Invitation delivery status evidence boundary

[TASK-00270](../tasks/00270-TASK.md) adds the opt-in [`FindPendingInvitationDeliveryStatus`](../../docs/credential-delivery.md#ordinary-pending-invitation-status) package Query. It returns the exact pending ordinary invitation's latest delivery ID, recorded state, expiry and origin in one safe View. The broader `FindInvitationDeliveryStatus` remains unchanged for trusted operator lookup; it is not the ordinary-invitation GET. This advisory read does not prove rollback, mailbox arrival or eligibility for a recovery write.

Independent Specification and Standards reviews accepted the package, and independent Common QueryBus QA passed 30 checks: exact latest generation, ordinary pending scope, safe absence, an allowlisted View, no writes and unchanged trusted lookup. The advancing-base integration preserved the accepted operation. Focused checks passed (744 tests), as did a fresh full local build (10,404 tests; 12,374/12,374 Unit-only lines and 12,374/12,374 all-suite statements).

Each host still owns qualification of native `GET /invitations/{userId}`: live `MANAGE_INVITATION_DELIVERY` and exact target scope for an authorized User or explicitly authorized Agent, or human Super Admin admission under `MANAGE_USER_INVITATIONS`; refusal before dispatch without a Users directory grant; actual latest-generation repository behavior; and safe read-only responses with matching OpenAPI. Keep trusted CLI lookup distinct from CLI writes. Package proof does not qualify native HTTP, MCP, or private status notifications.

## Invitation delivery status downstream adoption

Source inspection found the gaps below. All seven planning PRs were published ready and their owned worktrees retired. This is planning proof, not implementation, host qualification, adoption or merge evidence.

| Project | Inspected revision | Gap and owning TASK | Planning PR |
| --- | --- | --- | --- |
| `fight-agent-os` | `10a451ee02d35efca2f3f6b0e335acc8af49ddb0` | Replace the GET's directory grant and broad lookup: [TASK-00901](https://github.com/johnnickell/fight-agent-os/blob/106d5df20ba1c57fb7c585e1a80a0d7640114ab2/planning/tasks/00901-TASK.md) | [#704](https://github.com/johnnickell/fight-agent-os/pull/704) |
| `project-symfony` | `5be3190b9eaf8e0daf92113c674cd42188dd295f` | Replace the GET's directory grant and broad lookup: [TASK-00054](https://github.com/johnnickell/project-symfony/blob/6bcc7473516225018a16f87cb691469447c5622d/planning/tasks/00054-TASK.md) | [#128](https://github.com/johnnickell/project-symfony/pull/128) |
| `project-laravel` | `481674e82469d821e98cb9e8d5d0414faab31840` | Add the missing native GET: [TASK-00056](https://github.com/johnnickell/project-laravel/blob/e9871527b1f46ee02703077fd08f00cd3afc096a/planning/tasks/00056-TASK.md) | [#102](https://github.com/johnnickell/project-laravel/pull/102) |
| `project-codeigniter` | `f475e009f05fafa2f3ddf2b38c16b28aefe4abc2` | Add the missing native GET: [TASK-00055](https://github.com/johnnickell/project-codeigniter/blob/e9cde7678a158cae504662ead2cdc6dbc51ceffb/planning/tasks/00055-TASK.md) | [#100](https://github.com/johnnickell/project-codeigniter/pull/100) |
| `project-slim` | `1de78fc0603c3c9b9f0f3a53ebc70de56b2469dc` | Add the missing native GET: [TASK-00075](https://github.com/johnnickell/project-slim/blob/5c60aca92b472bfd61d2f7220972573240c598e4/planning/tasks/00075-TASK.md) | [#112](https://github.com/johnnickell/project-slim/pull/112) |
| `project-yii` | `4dca2f4a92a97dde710db459816da45d0a3937af` | Add the missing native GET: [TASK-00059](https://github.com/johnnickell/project-yii/blob/84a83a55b6a58f9993de35db48033e730a9ff244/planning/tasks/00059-TASK.md) | [#92](https://github.com/johnnickell/project-yii/pull/92) |
| `fight-systems` | `5adca07a42b64d1235b48608da5784e8200a1d69` | Document the scoped read in EventCatalog: [TASK-00012](https://github.com/johnnickell/fight-systems/blob/f766cc49d10405b1256ffb3e4c5015cf210ac06f/planning/tasks/00012-TASK.md). TASK-00011 issuance remains independent. | [#30](https://github.com/johnnickell/fight-systems/pull/30) |

AccessControl `v0.14.0` does not contain the scoped Query. Downstream readiness requires a release containing it, not just a planning PR. After all six hosts adopt this read, run `$compare` on native admission, exact dispatch, absence/response mapping and read-only behavior. Record the compared revisions and any justified differences here.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 11 | [TASK-00269](../tasks/00269-TASK.md) | Inviting an ordinary User | done |
| 12 | [TASK-00270](../tasks/00270-TASK.md) | Inspecting invitation delivery | done |
| 13 | [TASK-00271](../tasks/00271-TASK.md) | Retrying invitation delivery | needs-triage |
| 14 | [TASK-00272](../tasks/00272-TASK.md) | Resending an invitation | needs-triage |
| 15 | [TASK-00273](../tasks/00273-TASK.md) | Correcting an invitation address | needs-triage |
| 16 | [TASK-00274](../tasks/00274-TASK.md) | Activating an account | needs-triage |
| 127 | [TASK-00403](../tasks/00403-TASK.md) | Listing pending ordinary invitations | needs-triage |
