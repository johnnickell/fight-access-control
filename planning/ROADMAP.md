# Roadmap

## Current planning handoff — BootstrapSuperAdmin

[TASK-00266](tasks/archive/00266-TASK.md) records the accepted package revision and its Symfony handoff.
Align first-user bootstrap and recovery across the five starters and Agent OS. Follow [EPIC-00022](epics/00022-EPIC.md) one operation at a time through the five starter v1.0.0 releases.
[Invitations and activation](tickets/00067-TICKET.md) come next. Fight Systems documents shipped behavior in EventCatalog.

The feature inventory describes intended behavior. Take a TASK into implementation only for a concrete gap.
If the operation already works, move on. No separate qualification run, host report or no-change PR is required.

## First priority — pre-v1 architecture enablers

TASK-00107's guidance candidate has independent Review ACCEPT and QA PASS; publication and final delivery
verification were pending at closeout. The current result is in `.runs/handoffs/TASK-00107/land.md` and the actual PR.
The Board owns current execution routing; remaining implementation is not implied by guidance acceptance.

John approved [EPIC-00015 — Pre-v1 Architecture and Supported Common Integration](epics/archive/00015-EPIC.md), its
four TICKETs ([00033](tickets/archive/00033-TICKET.md)–[00036](tickets/archive/00036-TICKET.md)) and all eight implementation TASKs.
The [Board](tasks/BOARD.md) derives execution priority and blockers from those records; this section is strategy,
not a separate queue or authority to execute.

| Priority | Accepted work | Purpose and dependency |
| --- | --- | --- |
| 10 | [TASK-00107](tasks/archive/00107-TASK.md) — Architecture and naming rules | Independently accepted guidance; reconciles old layout/single-service guidance with the approved target. |
| 11 | [TASK-00108](tasks/archive/00108-TASK.md) — MCP presentation/bindings in Adapter | Independently accepted; provides the canonical boundary before extending MCP features. |
| 12 | [TASK-00109](tasks/archive/00109-TASK.md) — Application capabilities and descriptive names | Independently accepted; combines cohesive inward capabilities and descriptive collaborators with 108's outward MCP boundary. |
| 13 | [TASK-00110](tasks/archive/00110-TASK.md) — Supported canonical Common contracts | Done: independently accepted canonical adoption of released Common v1.5.0; unfinished features retain their own integration tests/acceptance. |
| 201–202 | [TASK-00111](tasks/archive/00111-TASK.md) → [TASK-00112](tasks/archive/00112-TASK.md) — User revisions and synchronous capabilities | Direct synchronous owners now consume the complete User transitions; original independent acceptance remains recorded in each TASK. |
| 203–204 | [TASK-00113](tasks/archive/00113-TASK.md) / [TASK-00114](tasks/archive/00114-TASK.md) — AgentName and operation/read boundaries | Independently accepted, including TASK-00114's integrated authentication-base candidate. Its canonical Land handoff and PR #158 own current delivery results. |

MCP roots TASK-00084/00087/00091/00097 consume 108/110; existing descendants inherit those technical suppliers.
The owning TASKs distinguish accepted implementations from unfinished work. The [Common v1.5.0 readiness amendment](epics/archive/00014-EPIC.md#common-v150-readiness-amendment) clears their
former family/operation supplier holds; local implementation dependencies and feature verification remain. Laravel TASK-00105 and
CodeIgniter TASK-00106 keep order 104 and their existing prerequisites: no MCP, User-decomposition or Agent-operation
blocker is added. The broader redesign is not a blanket prerequisite or release gate for unrelated capabilities.

At the historical pre-adoption checkpoint, Common's inspected local `9e46565633a2ee44fefacf27fc97b6a711467190` had concurrent changes and approved refactors
through TASK-00192: canonical MCP foundation names, separate repository/UoW/read contracts, handler-owned use cases,
typed identities/values and Tool adapters. Those plans are orientation, not actual released/qualified API evidence.
TASK-00110 adopts only affected consumed canonical APIs when genuinely available; individual features qualify their
additional APIs and minima. No guessed version, stable claim from a dev snapshot, AccessControl compatibility alias,
Common/consumer mutation or dependency adoption is authorized through these planning edits.

## Future MCP permission integration — current acceptance

The [Common v1.5.0 readiness amendment](epics/archive/00014-EPIC.md#common-v150-readiness-amendment) clears all 16 remaining
MCP supplier-information holds. The Board owns current execution status and distinguishes executable work from
waiting work; existing local dependency edges and orders remain unchanged. For unfinished features,
minimum/ordinary-lane tests and independent acceptance remain implementation work. Fresh checks are required before protected sends, not a
guarantee excluding permission changes between check and send. Consumer ownership/scope/grants/continuity evidence
are application inputs tested with controlled fixtures, not unresolved operator decisions or production prerequisites.
The planning history below is superseded on those points; combined release/all five frameworks remain unchanged.

TASK-00085 and TASK-00086 are independently accepted with required nonvisual QA; TICKET-00026 is done.
Qualified TASK-00088 intake verified TASK-00086 PR #141 merged/integrated in `develop` at `7fc6c313c39df96f7e261144025433d2b5c46e31`;
its delivery marker is retired. Historical acceptance/Work checkpoints remain intact.
TASK-00088 and TICKET-00028 are done for accepted package implementation and nonvisual QA. Independent Review ACCEPT
and QA PASS cover candidate `b9db457d68e46cddbdde738d7e241fbc2b9bd891`; publication and final delivery were pending
at this checkpoint, with current results in `.runs/handoffs/TASK-00088/land.md`. [Its guide](../docs/agent-continuation-authorization.md)
owns composition; actual consumer scope/handoff/fence qualification stays separate.
TASK-00103 intake verified PR #142 merged/integrated in `develop` at `14eae522213d03c936cd03b34c1f8ef54ed81487`
on 2026-10-27T22:18:27Z, from published head `8d24b2b177208a8218a2258cf39fa2e87dac15d0`. Its marker is retired;
no TASK-00088 review/publication/merge action remains. The pending-at-checkpoint wording above is historical.
TASK-00103's shared PSR-15 admission and separately qualified Slim/Yii 3 journeys have independent Review ACCEPT and QA PASS on candidate `2807785e332187a36299c08ce3826e9fed585729`. Publication and final delivery were pending at closeout; current results are in `.runs/handoffs/TASK-00103/land.md`. See [HTTP composition](../docs/http-permission-admission.md).
TASK-00104 intake verified TASK-00103 PR #143 MERGED into `develop` at
`d4fda9b41fff0dde922c7dae569ee71805d0e358` on 2026-10-28T12:10:37Z, published head
`87e3d640aaf882c58dddfe2effbefa5c6fe05cf5` integrated in that selected base. Its marker is retired;
no TASK-00103 review/publication/merge action remains. The pending-at-closeout wording above is historical.
TASK-00104 has independent Review ACCEPT and behavioral QA PASS on candidate
`fb25934087f931527325c3d66aa49e2b83a944eb`. Optional native Symfony admission and its limits are described in the
[Symfony guide](../docs/symfony-permission-admission.md). Publication and final delivery were pending at closeout;
current result: `.runs/handoffs/TASK-00104/land.md`. Actual consumer qualification remains separate.
The remaining EPIC scope and combined release remain unfinished. The planning history below retains its original checkpoint.

## Current release handoff — v0.14.0 published

### Released

| Version | Date | Outcome |
| --- | --- | --- |
| `v0.14.0` | 2027-01-01 (UTC) | Ordinary invitation baseline and required audit, plus the bootstrap occupancy contract. See the [release overview](../docs/release-0.14.0.md) for verified publication and outstanding consumer checks. |

The [earlier releases](https://github.com/johnnickell/fight-access-control/blob/09536e83e95d071a1848b8410637eb22be0781b2/planning/ROADMAP.md#released) table preserves previous versions and their evidence.

## Human delivery expiry readiness prerequisite

The required [human credential-delivery expiry capability](wayfinder/archive/maps/human-credential-delivery-expiry-map.md) now
has approved upstream records, complete implementation/local verification, independent acceptance and applicable
behavioral QA. This package prerequisite for v0.5.0 is satisfied; final release certification is still required.
[WF-025](wayfinder/tickets/archive/WF-025-human-delivery-expiry-contract.md) is resolved: invitation/reset delivery expiry plus
full email-change authority/reservation expiry, including already-terminal delivery and changed User account states.
John confirmed [EPIC-00012 — Package-Owned Human Credential Expiry Cleanup for v0.5.0](epics/archive/00012-EPIC.md); its only
Wayfinder destination is written and the map is Closed. John approved its single cohesive requirement area, now
[TICKET-00020](tickets/archive/00020-TICKET.md), retaining the entire WF-025 matrix, then approved its sole implementation slice,
[TASK-00072](tasks/archive/00072-TASK.md). Full EPIC/TICKET/TASK decomposition is accepted and complete; Board execution selection,
implementation authority and placement were separately resolved for TASK-00072: John selected main and requested
inclusion of pending planning changes in its commit. At the pre-publication checkpoint, the implementation passes
206 focused tests / 2957 assertions and the complete gate (1993 tests / 37644 assertions), exact 6841/6841 product
statements and 971/971 changed-production statements. Subsequent revised candidate
`9bdf3822eb5f97505cca8bc76f2f1a14dc5d28d0` has independent technical acceptance (F1–F3 resolved, no findings) and
post-review nonvisual QA PASS: six scenario groups, 86 driver cases / 795 checks and 357 conformance tests / 5780 assertions.
Its accepted complete gate passes 2019 tests / 39818 assertions, exact 6841/6841 owned statements, no final warnings/skips.
TASK-00072 is done for accepted package implementation/local verification; automatic parent completion closes TICKET-00020
and EPIC-00012 in the same closeout. This package readiness prerequisite is satisfied, not release certification or actual
consumer qualification. John authorized landing; final PR publication verification is pending at this tracked checkpoint.
The TASK's ignored landing receipt owns fresh checks, administrative-only provenance and actual PR/remote identity.
Before this implementation, due discovery could not clean recoverable invitation/reset
work after downtime through grant expiry; the unchanged due path now has separate expired discovery/direct cleanup. Email reservations must not remain stranded because delivery finished or the account
became inactive; no consumer product/provider wiring is enabled. This follow-up does not reopen completed EPIC-00009
or its original delivery predecessors. Agent OS `TASK-00024` is the external blocked consumer work, not an AccessControl
dependency edge. Package proof must be distinguished from actual PostgreSQL consumer qualification/adoption. Tagging,
signing, pushing and publication remain separately authorized; the Board still owns execution priority, unchanged by
this approved decomposition.

## MCP package acceptance

Fight Common ^1.3 supplies the released Tool API; inspected v1.3.0 revision/signatures and limits are recorded in
[TASK-00035](tasks/archive/00035-TASK.md#verified-fight-common-v130-contracts). TASK-00035 and TASK-00069–00071 now have
independent technical acceptance and behavioral QA and are integrated through PR #113. EPIC-00005/00011 and their
TICKETs are done. Both destinations are included in v0.5.0 preparation; no TASK is waiting on the former Common gate.
The related Wayfinder map remains Closed. Actual consumer MCP runtime, security, seed/grant and persistence
qualification remain separate; package acceptance is not publication or adoption.

## Feature package acceptance

[EPIC-00010 — Permission-Based Feature Flags](epics/archive/00010-EPIC.md) has an approved three-TICKET decomposition from
its closed [Wayfinder map](wayfinder/archive/maps/permission-based-feature-flags-map.md):
[TICKET-00015](tickets/archive/00015-TICKET.md) establishes registration/provisioning,
[TICKET-00016](tickets/archive/00016-TICKET.md) defines fresh Permission-based availability for Users and Agents, and
[TICKET-00017](tickets/archive/00017-TICKET.md) defines management and guarded retirement. The latter two build on the first's
shared contracts; each includes its evidence and consumer integration obligations. Consumers separately own
persistence, scanning, enforcement, UI, and deployment; actual CMS adoption is not included.

TICKET-00015's approved chain is [TASK-00061](tasks/archive/00061-TASK.md) (declarations/inventory) →
[TASK-00062](tasks/archive/00062-TASK.md) (atomic provisioning) → [TASK-00063](tasks/archive/00063-TASK.md) (preparation validation and
reusable contract scenarios). John approved method-only/nonrepeatable Attributes and one transaction per provisioning
pass, with fresh-state retries and no promise of reliable event delivery. TICKET-00016's approved
[TASK-00064](tasks/archive/00064-TASK.md) depends only on TASK-00062 and delivers the complete fresh, ID-safe evaluator with
existing User/Agent snapshots or null, boolean availability, and distinguishable errors. No shared authority-interface
change is needed. TICKET-00017 now has approved [TASK-00065](tasks/archive/00065-TASK.md) (Permission reference protection,
after 00062), [TASK-00066](tasks/archive/00066-TASK.md) (management, after 00065/00064), and
[TASK-00067](tasks/archive/00067-TASK.md) (guarded retirement and final lifecycle evidence, after 00066/00063).
John approved shared revision-1 creation, increments only on real status/Permission changes, expected revisions for
updates/deletion, and explicit broken-binding reads using existing pagination. Consumer confirmation and authorization
remain separate. At the decomposition checkpoint all three TICKETs and seven TASKs were planned; that planning
handoff alone authorized no implementation, release target or execution worktree.

All seven TASKs subsequently obtained independent technical acceptance and behavioral QA. TASK-00067's clean
accepted candidate `8e33f0847d41aff562e6258b1a360d70d152dfe1` supplies actual guarded retirement/reintroduction
and final traceability; QA passes seven scenarios / 260 executable checks plus an instruction walkthrough.
Its accepted full gate passes 1849 tests / 35482 assertions, exact 6627/6627 statements. Automatic parent
completion closes TICKET-00017 and EPIC-00010 in the same TASK closeout; TICKET-00015/00016 are already done.
Package acceptance is complete, not actual consumer scanner/database/UI/security/runtime qualification. John
authorized TASK-00067 landing; publication remained pending at that tracked checkpoint. Its PR #107 is now merged
into the selected release baseline. The complete Feature capability is included in v0.5.0 preparation; certification,
publication, actual consumer adoption and deployment remain separate.

## Route to 1.0.0

1. Publish completed framework-neutral capabilities as reviewed pre-`1.0.0` package releases, beginning with
   `v0.1.0`, without making full starter implementation a package-release prerequisite.
2. Implement the full Symfony, Laravel, Yii,
   CodeIgniter, and Slim starter skeletons against tagged package versions.
3. Feed shared compatibility findings into reviewed subsequent `0.x` releases while framework-specific fixes
   remain in their owning starter repositories.
4. Run a separate stability review before authorizing a `1.0.0` release.
5. Keep implementation, commit, push, pull request, merge, release, and publication as separate approvals.

[Earlier roadmap](https://github.com/johnnickell/fight-access-control/blob/09536e83e95d071a1848b8410637eb22be0781b2/planning/ROADMAP.md)

## Record Status Projection

<!-- generated:epic-status:start -->
| EPIC | Target | Status | Tickets | Tasks |
| --- | --- | --- | --- | --- |
| [EPIC-00022](epics/00022-EPIC.md) | unassigned | done | 15 | 137 |
<!-- generated:epic-status:end -->
