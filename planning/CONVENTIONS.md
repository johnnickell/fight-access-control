# Planning Conventions

## Lightweight work routing

For “What's next?”, `next`, `/skill:next`, or an unqualified `/ask-matt`, use the routing entry in root AGENTS.md.
Honor an explicit narrower user selection; otherwise preserve Board priority.
This read-only path precedes general orientation; full implementation, review, QA and delivery requirements
still apply when the selected workflow is invoked.

1. Run the documented read-only planning validator once when available. Failure stops selection with the
   actual error and planning-owner handoff; do not refresh views. Without a validator, disclose that limitation
   and check selected record metadata against the authored Board; do not claim generated freshness.
2. Read only the Board's current human decision, active work, and (if no active work) first ready entry.
   Use local section names and authoritative order. Return all active TASKs, not a new winner. Inspect selected
   TASK metadata and its current handoff, plus blocker metadata only as needed. An unresolved contradiction
   is a named input gap, not permission to audit every record or infer acceptance from `done`.
3. Read the Wayfinder index's map-status/frontier inventory. Closed or decision-complete maps need no historical
   reread. For active/open maps, read only current frontier and decision/dependency status or explicit external
   prerequisite evidence needed for availability. Unknown state or an absent frontier needs its owner's input.
   Multiple available maps remain independent choices; no global priority is implied.
4. Use the Board/Roadmap's current planning handoff for unfinished decomposition, including closed maps.
   Verify the named phase in the owning record's current progress/approval section. Map closure, parent status
   and child counts do not prove complete decomposition. If the handoff is missing or contradictory, report
   the missing phase/owner; do not reconstruct it by reading every closed map and descendant.
5. Read canonical review/QA identity and disposition only when they change the selected route. Unresolved
   identity is an evidence handoff, never acceptance. Confirm a suggested skill from supplied capability
   metadata/bindings; load its full instructions and references when invoked, not merely to recommend it.

Prefer heading searches and bounded section reads. Aim to retrieve no more than about 24,000 characters
of routing evidence unless the user requests a deeper audit. If a fact cannot be verified within that budget,
report it as unverified in this pass; ask for a human decision only when one is actually missing. Do not read
append-only task histories, other worktrees' entire tasks, general architecture,
or all receiving skills to produce a recommendation. Return TASK, WAYFINDER, and relevant PLANNING/HUMAN INPUT;
stop without invoking a workflow or changing files. Missing indexes are reported, not fabricated.

During authorized planning updates, keep current Board/Roadmap handoffs source-linked and concise: target,
phase, pending decision/owner. Keep Wayfinder inventory/frontier pointers current. These are navigation aids,
not another backlog or proof of delivery. Preserve generated sections and all historical decisions.

Routing sources: [TASK Board](tasks/BOARD.md), [Wayfinder inventory](wayfinder/README.md), [Roadmap](ROADMAP.md).

## Workflow continuations

Use the actual selected ID in every copyable `Next:` command; `TASK-NNNNN` below denotes that substitution, not
an executable target. A recommendation neither invokes the command nor grants authority. Confirm capability from
supplied provider resources or the [workflow binding](agents/project-profile.md#agent-os-workflow-binding), including
explicit-only skills; load the owning instructions when invoked.

| Established state | Recommend and stop |
| --- | --- |
| Unimplemented approved work, ongoing implementation or confirmed implementation/QA defects | `/skill:build TASK-NNNNN`; preserve the selected checkout, ledger and consumed revision allowance |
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
already included in invocation. QA INCOMPLETE is evidence recovery, not speculative repair; QA FAIL does not reset
the shared revision allowance. Preserve canonical reports and previous attempts on resume.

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
No force/prune, shared shutdown, suppressed cleanup errors or guessed success.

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

`./bin/planning-check` and `./bin/archive-planning` use the first runtime that can run the requested mode in
main or a linked worktree. This order also applies to `--write` and `--apply`:

1. **Host PHP.** Use local `php -n` with your user permissions before contacting Docker. The minimum is stable
   PHP 8.5.14 on the 8.5 line. PHP parses the arguments before checking support for the requested operation.
   Help, syntax errors and archive refusals decided from arguments alone need no planning file reads, Git or
   write access. If an apply needs record reads to decide eligibility, PHP checks for those read capabilities
   first and reports any refusal before requiring Git or a writer. Preview also needs no Git or write access.
2. **Running PHP service.** Reuse a compatible service only if its checkout label and source bind match this
   checkout and a linked checkout has its Git common directory mounted read-only. If the linked checkout's Git
   locator cannot resolve in the service, Git-backed commands try the prepared image instead. Reads can use a
   read-only source bind. For a write, the PHP planner identifies the changes before mutation. You need write
   access to those paths on the host and in the service under your user and group IDs. Unchanged Markdown and
   views do not need write access.
3. **Prepared image.** If neither qualifies, use disposable containers from the prepared local image with
   networking disabled. The checkout and Git metadata start read-only, including when PHP plans a write. The
   image mounts a linked checkout and its Git common directory at their host paths so relative and absolute
   Git locators both resolve without changing metadata. Refresh binds only changed views writable. Archive
   apply also binds changed link files and the directories needed to move the selected records. Other existing
   files and subtrees in those directories stay read-only. A move can create new entries in its source and
   destination directories; avoid concurrent edits during apply.
   Prepare a missing or incompatible image explicitly with `./bin/up --build-only` from main.

For planning validation, refresh and eligible archive applies, each runtime must be able to read Git metadata
in the selected checkout before it starts the command. If Git can read the metadata but finds that `.runs` is
not ignored, the planning command reports that validation error without falling back to another runtime.

The commands stay offline and do not build or pull images, start Compose, or install dependencies. They need
neither Composer nor `vendor/`. Validation, preview, help and rejected arguments do not write. Once a command
starts, its result is returned directly; a failure does not trigger another runtime.

In a prepared PHP environment, use `php -n scripts/planning_portfolio.php [--write]` or
`php -n scripts/archive_planning.php` with the same archive arguments listed below. These commands use Git and
local files; they never call Docker. The shared quality gate uses the direct PHP validator.

Run `php -n scripts/qualify_planning_portfolio.php` in a prepared PHP environment to check Board next-action
precedence against synthetic records without writing planning files. Qualify archive apply only in a disposable
checkout without local work or a dependency tree; never apply an archive to live work just to test it.

## Generated planning views

Record frontmatter is canonical. The [Task Board](tasks/BOARD.md) is the only generated portfolio-wide
TASK listing. The [Tasks README](tasks/README.md) is a navigation page, not a generated view. EPIC/TICKET
indexes and child lists, as well as the Roadmap record-status projection, are also generated. Roadmap strategy
is authored. After a planning-record edit, run
`./bin/planning-check --write` to close eligible parents and regenerate the views. Then validate. If
`./bin/build` is the applicable gate, its fresh planning phase supplies that validation; otherwise run
`./bin/planning-check` directly.

Both forms stay offline. Read-only validation checks IDs, parents, dependencies and cycles, local links,
ignored run space and view freshness without writing completion metadata. On a stale-view failure, the check
lists affected paths and the checked working tree's Git HEAD. In pull request CI, that can be a test merge
commit rather than the branch tip.
Integrate the intended base locally, regenerate the views, and review the diff before committing. Do not hand-edit
generated rows or regenerate them in CI.

The Board separates In Progress, Ready Frontier, Waiting, Needs Info, Human Action, Triage and Recently Done.
Its rows use **Order | TASK ID | Title | Parent TICKET | Status | Blocked by | PR**. Parent and blocker links
show real IDs; parent links also show titles.

For next work, surface current human decisions and active work first, then the first executable ready TASK.
Otherwise show the first `needs-info` or first `needs-triage` TASK in that order and say what is missing;
neither is executable. If only dependency-blocked unfinished work remains, report waiting and its unmet blockers.
Say there is no unfinished work only when all TASKs are terminal or the portfolio is empty.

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
