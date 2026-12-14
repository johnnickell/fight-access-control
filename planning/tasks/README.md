# Tasks

Tasks are executable vertical slices. Their `ticket` frontmatter normally connects them to a parent Ticket;
standalone bugs and chores leave `ticket` empty and declare `kind`. `blocked_by` contains only Task IDs. This
generated index is a projection; Task records are canonical for scope, dependencies, acceptance, and verification.
The [Task Board](BOARD.md) is the operational projection.

<!-- generated:task-index:start -->
| Order | TASK ID | Title | Parent TICKET | Status | Blocked by | PR |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | [TASK-00251](00251-TASK.md) | Keep isolated PHP verification and cleanup outside the main mount | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/359 |
| 2 | [TASK-00252](00252-TASK.md) | Adopt Fight Common v2.0.0 and audit AccessControl for v1.0.0 readiness | — (standalone chore) | done | — | https://github.com/johnnickell/fight-access-control/pull/360 |
| 3 | [TASK-00253](00253-TASK.md) | Generate clean empty planning indexes | — (standalone bug) | done | — | https://github.com/johnnickell/fight-access-control/pull/357 |
| 4 | [TASK-00254](00254-TASK.md) | Keep Fight Access Control run evidence in its owning workspace | — (standalone chore) | ready-for-agent | [TASK-00251](00251-TASK.md) |  |
| 5 | [TASK-00255](00255-TASK.md) | Retire the Fight Access Control file backlog at hosted activation | — (standalone chore) | needs-info | [TASK-00251](00251-TASK.md) |  |
<!-- generated:task-index:end -->
