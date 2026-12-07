---
id: TICKET-00064
epic: EPIC-00021
title: Choose the first compatible PHP runtime for planning and archive
status: ready-for-agent
---

# Choose the first compatible PHP runtime for planning and archive

## Problem and Outcome

Contributors should be able to validate or refresh planning views and preview or apply an explicit archive in
main or in a linked worktree without preparing more runtime than the command needs. Today only plain planning
validation tries host PHP, and neither command considers a running PHP service before starting a one-off.

## Use Cases and Contracts

- A contributor runs `./bin/planning-check` to validate views or adds `--write` to refresh them. They run
  `./bin/archive-planning` to preview explicitly selected record moves or add `--apply` to perform them.
  Validation, preview, help and invalid arguments must not write. Refresh and apply require caller write access
  in the selected checkout. Preserve existing arguments, diagnostics, and archive eligibility rules.
- Try compatible host PHP CLI before contacting Docker, including for writes. Require stable PHP 8.5.12 or newer
  on the 8.5 line and the capabilities the requested mode needs under `-n`.
- Otherwise, use a compatible, already-running service only if its identity and source bind match the exact
  checkout, Git access works where required, and the caller can write where the mode requires it. For linked
  worktrees, verify the expected read-only Git common-directory mount. A read-only mode does not require a
  writable source bind.
- Otherwise, use a disposable one-off from the explicitly prepared local image, with networking disabled and
  read-only binds for reads. Give writes only the required checkout access. Never build, pull, start Compose or
  install dependencies implicitly. If no option qualifies, name the missing prerequisite and the explicit setup
  action. After the command starts, return its result without retrying elsewhere.
- These are local maintenance commands and queries, not application Commands or Queries. No application Events,
  permissions or schema changes apply. The operating system's file permissions and the runtime's mount access
  govern local reads and writes; the existing archive validation still governs which records may move.

## Sequencing and Exclusions

The maintainer approved one implementation Task, [TASK-00246](../tasks/00246-TASK.md), with no blockers.
This requirement has no dependency on the Fight Common migration and does not reopen the historical PHP migration. Keep `bin/*` public, retain the `scripts/` layout, and keep planning and archive offline without
Composer or `vendor/`. Leave host orchestration, the package gate and MkDocs unchanged. Host PHP bootstrap
implementation, sibling-repository changes, publication, release and deployment are out of scope.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 569 | [TASK-00246](../tasks/00246-TASK.md) | Use the first compatible PHP runtime for planning and archive | ready-for-agent |
## Acceptance Evidence

- [ ] Demonstrate host, exact-checkout service and prepared-image selection in main and linked checkout fixtures.
  Show that an incompatible runtime, another checkout's service or insufficient access is rejected before the
  requested command starts. Show that host PHP can run both commands without Docker.
- [ ] Verify that validation, archive preview and rejected input do not modify files. In disposable checkouts
  without `vendor/`, verify write-mode parity on equivalent inputs, caller ownership, and isolation from the
  other checkout and shared Git metadata.
- [ ] Verify offline operation, actionable setup guidance when nothing qualifies, and unchanged exit results
  without a retry after planning or archive failure. Keep the existing package gate intact.
