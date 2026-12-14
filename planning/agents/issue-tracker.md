# Issue Tracker

Resolve work from the canonical TASK file in `planning/tasks/`, never from an inferred TICKET or GitHub number. Before
implementation, confirm its acceptance criteria, dependencies, branch, seams, and verification commands.

A TASK is executable only when its status is `ready-for-agent` and every `blocked_by` TASK is terminal. Use
the purpose-named `.runs/` subdirectories in the [project profile](project-profile.md#tests-and-delivery) for scratch
and copy durable outcomes back into the TASK. Reuse the operator-selected or existing registered checkout.
For new isolated TASKs, follow the [allocation rule](../../docs/engineering/LOCAL_TOOLING.md#allocate-or-resume-isolated-work)
from the canonical main checkout resolved through Git. The sibling source and private runtime paths are separate;
legacy registrations keep their existing paths. Run from the selected checkout and follow the target's guarded
retirement procedure from canonical main.

Keep the TASK, Board, parent TICKET, EPIC, and Roadmap synchronized. A TASK becomes `done` only after acceptance
criteria pass, `./bin/planning-check` and `./bin/build` are green, durable evidence is recorded, and its board
projection is synchronized.
