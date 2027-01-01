# Fight AccessControl contributor instructions

## Work routing

For “What's next?”, `next`, `/skill:next` or an unqualified `/ask-matt`, start at the
[Board](planning/tasks/BOARD.md). Honor a narrower selection; otherwise surface the current human decision and
active work before choosing the first executable ready TASK. Follow [lightweight routing](planning/CONVENTIONS.md#lightweight-work-routing)
and use the [Wayfinder index](planning/wayfinder/README.md) for map frontiers. Recommend the [next stage](planning/CONVENTIONS.md#workflow-continuations)
and stop. Do not dispatch work, change files or check historical PRs from navigation.

## Begin work

Read the selected record and applicable parent decisions. Check current source and Git state; preserve unrelated work.
Use the rules for the work at hand, not a full project orientation:

| Work | Read |
|---|---|
| Planning and tracking | [Planning](docs/engineering/standards/Planning.md) and [planning conventions](planning/CONVENTIONS.md) |
| Business behavior and placement | [Architecture](docs/engineering/standards/Architecture.md#accesscontrol-placement-and-dependency-rules), [Naming](docs/engineering/standards/Naming.md), owning [guides](docs/index.md), applicable [ADRs](planning/adr/README.md) and [glossary](GLOSSARY.md) |
| PHP and package contracts | [PHP](docs/engineering/standards/PHP.md), [PHPCS](phpcs.xml) and [contract qualification](docs/engineering/php-contract-qualification.md) |
| HTTP or React/TypeScript | [HTTP](docs/engineering/standards/HTTP.md) or [Frontend](docs/engineering/standards/Frontend.md), as applicable |
| Verification and independent assessment | [Testing](docs/engineering/standards/Testing.md) and [Review](docs/engineering/standards/Review.md) |
| Checkout, runtime or Git delivery | [Delivery](docs/engineering/standards/Delivery.md) and the relevant [local tooling runbook](docs/engineering/LOCAL_TOOLING.md) |
| Standards changes | [Governance](docs/engineering/standards/Governance.md) |
| Optional Agent OS, local exceptions or package bindings | Relevant section of the [project profile](planning/agents/project-profile.md) |

Fresh Build or Work defaults to a registered isolated checkout. Honor an explicit checkout; resume the exact
existing run. Do not fall back to main. [Delivery](docs/engineering/standards/Delivery.md#worktree-and-resource-ownership)
owns selection, conflict checks and resource evidence.

Use the [shared lifecycle and check selector](docs/engineering/LOCAL_TOOLING.md) for managed TASKs.
Keep existing allocations and interrupted work on their owning installation.

Use focused checks while iterating. Bugs start with a failing regression. Apply the local gate and reuse policy
in Testing; report warnings and incomplete evidence. Keep requirements in planning and private run evidence in
canonical ignored `.runs/`. Do not accept your own work.

Follow the current request's effect limits. Explicit Build delegates its stated effects; planning approval and
recommendations do not. Merge, release and deployment remain separate. Use plain language and state the result,
limits and next action first.
