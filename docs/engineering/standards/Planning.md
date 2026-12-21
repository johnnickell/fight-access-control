# Planning

Individual Markdown records own requirements, status, dependencies and execution priority; generated views
show them. [Planning Conventions](../../../planning/CONVENTIONS.md) owns AccessControl's schema and procedure.
Use its linked record locations and templates; do not migrate records as a side effect of feature work.

| Level | Responsibility | Adopted identity/path |
|---|---|---|
| EPIC | Business destination, decisions, boundaries | `EPIC-NNNNN`, `planning/epics/NNNNN-EPIC.md` |
| TICKET | Related use cases and requirements | `TICKET-NNNNN`, `planning/tickets/NNNNN-TICKET.md` |
| TASK | Bounded implementation, normally one PR | `TASK-NNNNN`, `planning/tasks/NNNNN-TASK.md` |
| SUBTASK | Dependency-ordered execution assignment | Ignored run artifacts belonging to a TASK |

Grilling produces only the EPIC. Decompose EPIC → TICKET → TASK before switching to implementation; support doing both decomposition stages in one requested session. Each TASK normally covers a full use case. Layer-based SUBTASKs are legitimate. A significant SUBTASK can have a separately agreed PR with dependency/merge order and integration ownership recorded; the parent TASK still owns full acceptance.

## Record content and readiness

Every planned use case names actor, trigger, outcome, commands, queries, events, expected side effects, validation, permissions, rejection behavior, and acceptance evidence. Use justified N/A where a concern does not apply. Schema/data changes, compatibility, and failure/recovery consequences are included when relevant. Keep proposed decisions separate from accepted requirements.

Use the local [TASK lifecycle](../../../planning/CONVENTIONS.md#task-frontmatter-and-lifecycle) for statuses,
blockers and priority.

## Generated navigation

Follow the [generated-view procedure](../../../planning/CONVENTIONS.md#generated-planning-views) for updates
and offline validation. Complete [eligible parents](../../../planning/CONVENTIONS.md#automatic-parent-completion)
in the same operation. Use the [archive procedure](../../../planning/CONVENTIONS.md#archive-operation--explicit-command-only)
only on explicit request.
