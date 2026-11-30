---
id: TICKET-00062
epic: EPIC-00020
title: Keep package builds reusable and recoverable
status: ready-for-agent
---
# Keep package builds reusable and recoverable

## Problem and Outcome

Cover audit findings #5 and #9 in [EPIC-00020](../epics/00020-EPIC.md). Maintainers should be able to resume builds or Docker teardown after an interruption and reuse valid build results after previewing docs.

## Use Cases and Contracts

- A maintainer repeats a build or Docker teardown after an interrupted evidence or configuration write. Leftover temporary files must not block the next attempt. Retain atomic replacement and clean up only the current invocation's temporary file on ordinary failure.
- A maintainer generates a local docs preview. Generated preview output alone must not invalidate the package fingerprint. Changes to actual documentation and tooling inputs must remain visible to the build.
- This is maintainer tooling and filesystem behavior. No package Commands, Queries, Events, permissions, or domain persistence changes apply.

## Sequencing and Exclusions

No broad cleanup, cache redesign, or quality gate changes. Coordinate with TICKET-00063 only if the format or location of build planning evidence changes.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 535 | [TASK-00212](../tasks/00212-TASK.md) | Make build evidence writes and Docker teardown recover from interruption | ready-for-agent |
| 536 | [TASK-00213](../tasks/00213-TASK.md) | Keep generated docs previews out of the package build fingerprint | ready-for-agent |
## Acceptance Evidence

- [ ] Owning command checks show leftover temporary files do not prevent subsequent publication or teardown, while write failure remains visible.
- [ ] Equivalent package inputs reuse build evidence after a docs preview; a real input change is still detected.
