# Planning Conventions

## Lightweight work routing

For “what’s next?”, run `./bin/planning-check` once and read the [Board](tasks/BOARD.md).
Report human decisions and active work first. Otherwise recommend the first authorized, unblocked
ready TASK in Board order. If none qualifies, identify the first hold and what clears it.
Open only the records needed to explain the choice. A recommendation does not start work.

## Workflow continuations

Use the actual selected ID in every copyable `Next:` command; `TASK-NNNNN` below denotes that substitution, not
an executable target. A recommendation neither invokes the command nor grants authority. Confirm capability from
supplied provider resources or the [workflow binding](agents/project-profile.md#agent-os-workflow-binding), including
explicit-only skills; load the owning instructions when invoked.

| Established state | Recommend and stop |
| --- | --- |
| Unimplemented approved work, ongoing implementation or confirmed implementation/QA defects | `/skill:build TASK-NNNNN`; preserve the selected checkout, matching evidence and explicit operator limits |
| Explicit implementation-only request | `/skill:work TASK-NNNNN` |
| Committed implementation with required verification, awaiting independent acceptance | `/skill:review TASK-NNNNN` in a fresh independent session |
| Current acceptance, but QA or its applicability unresolved | `/skill:qa TASK-NNNNN` in a fresh independent session, including non-UI instructions |
| Current acceptance and applicable QA satisfied, including justified N/A | `/skill:land TASK-NNNNN` within publication authority |
| QA INCOMPLETE or a genuinely missing brief/runtime/tool/decision | Name the concrete missing input and owner; resume the affected stage after recovery |
| Stale/wrong-subject/contradictory Review or QA evidence, or uncertain findings | Evidence owner reconciles the subject or obtains independent reassessment; do not guess acceptance or manufacture edits |
| Hosted merge checks are pending | Publish the ready PR with the TASK done, report CI pending and complete guarded cleanup |
| Accepted candidate plus permitted administrative closeout, final delivery proof pending | Land verifies delivery and the provenance bridge; no recursive status commit or new review solely for delivery |
| Verified open PR delivered | Human review/merge of the actual PR URL; no automatic merge or next TASK |

Stage handoffs remain narrower than default navigation: Work hands committed changes to independent Review;
Review implementation blockers and QA-confirmed defects hand canonical findings to Work, then fresh Review and
affected QA. An active Build coordinator continues those delegated stages instead of stopping to ask for approvals
already included in invocation. QA INCOMPLETE calls for the missing evidence.
Respect explicit operator limits. Preserve canonical reports and previous attempts on resume.

Finish each stage with outcome, subject, verification/limitations, durable evidence pointer and an explicit `Next:`
command or concrete prerequisite. Do not replace a known continuation with generic `/skill:next`. Planning handoffs
name the accepted phase and actual EPIC/TICKET/map target; unresolved approval stays human input. The workflow
binding explains optional Agent OS use; [Delivery](../docs/engineering/standards/Delivery.md#workflow-authority)
owns effect limits and [local tooling](../docs/engineering/LOCAL_TOOLING.md#run-evidence-and-recovery) owns run paths.

These conventions own local planning structure, lifecycle, generated views, Wayfinder continuity and archiving.
The durable planning model is **EPIC → TICKET → TASK**.

## Publication closeout

Land closes independently accepted TASKs, eligible parents and applicable current Board/Roadmap/README/context
handoffs during delivery under [the project profile](agents/project-profile.md#integrated-delivery-and-resource-retirement).
Validate the exact live own PR/default/base/head and remote candidate; missing or contradictory evidence holds
the affected action. Keep live delivery/cleanup results in the durable ignored receipt and actual PR, not a
tracked marker/table or persistent pending-merge queue. Human merge remains separate; no routine post-merge
planning maintenance or remote-head deletion. Historical acceptance/publication checkpoints and independent
reports remain evidence, not current instructions. A TASK's `pr` is publication history, not live merge proof.

Before marking a TASK `done`, require independent acceptance, applicable QA, and the checks that
[Testing assigns to its diff](../docs/engineering/standards/Testing.md#gate-boundaries). When a prose-only TASK
limits verification to focused checks and changes no build inputs, do not add a product build just to close.
Record durable outcomes in the TASK and keep the run evidence in the [canonical ignored directory](../docs/engineering/LOCAL_TOOLING.md#run-evidence-and-recovery).
Use the [generated-view procedure](#generated-planning-views) for the closeout update.

Routing does not scan historical PRs or dispatch delivery.
Land completes eligible owned local Git/Docker/storage retirement with preserved creation provenance, fresh
identity/all-consumer qualification and verified absence/preservation; unknown/shared/durable resources hold.
Only the owning, guarded retirement command may force-delete a local branch, and the branch tip must exactly
match the verified published head. If the checkout still exists, it must be clean and at that same commit.
If interrupted cleanup left the checkout absent, retry only through the owning command with the original
teardown locator. Its `wt remove --force-delete` flag applies to branch deletion only. Do not bypass
publication or resource checks, force-remove a dirty worktree, force-push, delete a remote branch, force-remove
Docker resources, prune, or shut down shared services. Report cleanup failures and do not claim success without
verification.

## Downstream adoption

Plan downstream adoption one AccessControl use case at a time. Use the
[starter baseline](starter-api-and-adapters.md) and record the results in the owning AccessControl TICKET.

1. **Inspect the seven targets.** Check `fight-agent-os`, `project-symfony`, `project-laravel`,
   `project-codeigniter`, `project-slim`, `project-yii`, and the `fight-systems` EventCatalog. Cite each
   inspected revision and record a real gap, existing coverage, or why the target is intentionally unaffected.
   Reuse or update existing TASKs where possible. Create a TASK only for a real gap, not for sign-off alone.
2. **Keep work at its owner.** AccessControl implements and tests shared business behavior. Hosts test their
   integration: thin framework-native adapters, direct CommandBus or QueryBus dispatch (or the supported
   synchronous boundary), shared validation and OpenAPI definitions where applicable, and removal of superseded
   application orchestration. In EventCatalog extend the domain model and flows, reusing existing actors,
   entities, relationships, Commands, Queries, Domain Events and business rules.
3. **Separate planning from readiness.** Name the required AccessControl release or dependency. If the exact
   version is not yet available, record what it must contain. Mark a downstream TASK `ready-for-agent` only
   when its implementation prerequisites are met; a ready planning PR does not make adoption ready.
4. **Finish the planning handoff before closing the AccessControl TASK.** In each owning repository, use an
   isolated worktree; check planning records, links and whitespace; commit, push without force and open or
   update a verified ready PR to `develop`. Retire each extra worktree after publication under its delivery
   rules. Link the downstream TASKs and PRs, and record the other target dispositions, in the AccessControl
   TICKET. Publication and cleanup must be complete; downstream implementation and merges remain independent.
5. **Schedule the comparison.** Record a follow-up `$compare` in the TICKET across the six hosts once the use
   case has been adopted. The comparison itself does not block AccessControl planning closeout.

## Directory Structure

    planning/
      adr/              Architecture Decision Records
      agents/           Focused project guidance
      epics/            Business destinations
      tickets/          Related use cases and requirements
      tasks/            Executable vertical slices and generated Board
      wayfinder/        Pre-implementation maps, decision tickets, and research
      ROADMAP.md        Strategy plus generated EPIC status projection
      MIGRATION.md      Historic PRD/Ticket identity map

## Automatic parent completion

When a TASK becomes `done` or `wontfix`, complete eligible parent TICKETs and then EPICs in the same operation.
Count live and archived children. A live, non-terminal parent with at least one child closes when every child
is terminal: use `wontfix` if every child is `wontfix`, otherwise `done`. Parents without children or with an
unfinished child remain open. Preserve already-terminal and archived parents.

Child acceptance and intentional `wontfix` decisions remain with the child records. Parent completion requires
no separate assessment, independent review, QA, confirmation, or skill invocation. Record any remaining work as
an unfinished child rather than a separate parent-closeout gate. Parent status does not assert review, merge,
release, deployment or publication, and completion never archives records automatically.

Apply completion and update the views together using the [generated-view procedure](#generated-planning-views).

## Records and naming

| Level | Identifier | File | Parent |
| --- | --- | --- | --- |
| EPIC | EPIC-NNNNN | planning/epics/NNNNN-EPIC.md | — |
| TICKET | TICKET-NNNNN | planning/tickets/NNNNN-TICKET.md | epic: EPIC-NNNNN |
| TASK | TASK-NNNNN | planning/tasks/NNNNN-TASK.md | ticket: TICKET-NNNNN, or standalone bug/chore |
| Wayfinder decision | WF-NNN | planning/wayfinder/tickets/WF-NNN-*.md | its map |

Each durable level has its own sequence. Check live and archived records before allocating an ID. Preserve
numbers, gaps, terminal records and `legacy_id` metadata. Historic PRD-NNNNN and T-NNNNN names are provenance
only; see [MIGRATION.md](MIGRATION.md). Do not reopen archived parents for unrelated work.

Every record directory keeps a copy-ready template beginning with _. Templates are not records and never receive
an identifier.

## TASK frontmatter and lifecycle

    ---
    id: TASK-00034
    ticket: TICKET-00011
    order: 34
    title: Brief executable slice
    status: ready-for-agent
    blocked_by: TASK-00033
    ---

| TASK status | Meaning |
| --- | --- |
| `needs-triage` | Not yet classified. |
| `needs-info` | A decision or evidence is missing. |
| `ready-for-agent` | Decisions are complete; executable only when every `blocked_by` TASK is terminal. |
| `ready-for-human` | Human judgment or an external action is next. |
| `in-progress` | Actively being changed. |
| `done` | Acceptance and required verification are complete; not merge or deployment. |
| `wontfix` | Intentionally closed without implementation. |

Keep `blocked_by` TASK edges after completion. Derive blocking from unfinished dependencies; never store
`blocked` as a status. Record an external blocker as a decision or evidence requirement, not a fictitious
TASK ID. Use `order` for execution priority (lower first); stable IDs only break display ties.

TASKs normally declare a live or archived `ticket: TICKET-NNNNN` parent. A standalone repair that does not belong
to an existing Ticket leaves `ticket` empty and declares `kind: bug` or `kind: chore`; it retains the normal TASK
order, lifecycle, acceptance, verification, blocker, and optional PR metadata. Do not invent a Ticket or EPIC
parent for this exception.

## Offline planning toolchain

`./bin/planning-check` and `./bin/archive-planning` use the selected managed host PHP CLI in the current
checkout, including for `--write` and `--apply`. Readable Git metadata is required for portfolio validation
and eligible writes. Writes also require access to the changed files and directories as the invoking user;
avoid concurrent edits. See [local check selection](../docs/engineering/LOCAL_TOOLING.md#select-and-run-checks)
for the shared selector and tooling prerequisite. No package image is needed.

The commands stay offline and do not build or pull images, start Compose, or install dependencies. They need
neither Composer nor `vendor/`. Validation, preview, help and rejected arguments do not write. Once a command
starts, its result is returned directly; a failure does not trigger another runtime.

In a prepared PHP environment, use `php -n scripts/planning_portfolio.php [--write]` or
`php -n scripts/archive_planning.php` with the same archive arguments listed below. These commands use Git and
local files; they never call Docker. The shared quality gate uses the direct PHP validator.

Use `./bin/planning-check` to verify the current Board against the records without writing planning files.
Qualify archive apply only in a disposable checkout without local work or a dependency tree; never apply
an archive to live work just to test it.

## Generated planning views

Edit the owning record. Run `./bin/planning-check --write` to refresh parents, indexes and the
[Board](tasks/BOARD.md), then validate with `./bin/planning-check` or the fresh planning phase of the
applicable `./bin/build`. The Board lists open TASKs by status and priority. Keep strategy in the [Roadmap](ROADMAP.md) and history in the archive.
Archive only on request with `./bin/archive-planning`.

## Wayfinder

Wayfinder maps link every owned decision under `planning/wayfinder/tickets/`, including closed decisions, in a
**Decision ID | Title | Type | Mode | Status | Depends on** table. One authored frontier names the next uncertainty
and must agree with decision status and dependencies. Wayfinder decision tickets are planning records, not
implementation TICKETs or executable TASKs. A closed map links its EPIC/TICKET/TASK handoff.

## Archive operation — explicit command only

Archiving is deliberate maintenance, never a completion side effect. Only archive on an explicit request. First
review the dry run, then use --apply only after the proposed moves are correct:

| Request | Command | Destination |
| --- | --- | --- |
| TASKs | ./bin/archive-planning tasks TASK-00001 … [--apply] | planning/tasks/archive/ |
| TICKETs | ./bin/archive-planning tickets TICKET-00001 … [--apply] | planning/tickets/archive/ |
| EPICs | ./bin/archive-planning epics EPIC-00001 … [--apply] | planning/epics/archive/ |
| Wayfinder map | ./bin/archive-planning wayfinder map-name [--apply] | planning/wayfinder/**/archive/ |

The tool fails closed unless selected records are terminal: a TICKET also requires terminal child TASKs, an EPIC also
requires terminal child TICKETs and TASKs, and a Wayfinder map requires closed decisions, an empty frontier, and an
implementation handoff. When applying, the tool repairs maintained Markdown links. Archive link repair deliberately
leaves `.runs`, `var`, and `graphify-out` untouched, so links there may still point to old paths. Immutable
receipts keep original identities with a migration map; archiving run artifacts is separate from archiving
planning records. After an applied archive, follow the
[generated-view procedure](#generated-planning-views) before committing the move.

## Delivery hygiene

- Branch feature work from develop; never commit directly to develop or main.
- Keep run coordination in ignored .runs/; preserve it until separate cleanup authorization.
- Before a feature PR, record the outcome in the TASK and update applicable parent progress and Roadmap strategy.
  Use the [generated-view procedure](#generated-planning-views) and verify no downstream `blocked_by` edge
  remains unfinished.
