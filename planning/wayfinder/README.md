# Wayfinder Maps

Wayfinder maps chart an uncertain feature before it becomes an EPIC, TICKET, or implementation TASK. A map is an
index of linked decision tickets, not a second source of decisions. Start with an active map's **Frontier**; when
none is available, `/ask-matt` should offer `/wayfinder` to chart a new feature.

The directly approved [EPIC-00015 refactoring plan](../epics/archive/00015-EPIC.md) is fully decomposed through TASK-00114
for its original scope. Its separately approved Agent-command follow-up is fully planned as
[TICKET-00053](../tickets/archive/00053-TICKET.md)/[TASK-00182](../tasks/archive/00182-TASK.md): void Commands and outcome Queries,
invocable sync or async without a transport assumption. Next: `/skill:next` for current Board selection;
no new map or reopening of Closed maps is needed. It amends future ownership/placement and adds canonical adapter/
Common prerequisites to unfinished EPIC-00014 MCP roots. Map handoffs below preserve their original decomposition
checkpoints; current blockers and execution priority belong to the [Board](../tasks/BOARD.md) and
[Roadmap enablers](../ROADMAP.md#first-priority--pre-v1-architecture-enablers), not historical source observations.

| Map | Status | Frontier | Handoff |
|---|---|---|---|
| [Pre-v1 documentation and developer tooling](archive/maps/pre-v1-maintenance-map.md) | Closed | — | All five decisions closed. [EPIC-00019](../epics/archive/00019-EPIC.md) and its five TICKETs are complete. |
| [Permission integration for evolving Common MCP capabilities](archive/maps/mcp-capability-permission-integration-map.md) | Closed | — | All decisions and [EPIC-00014](../epics/archive/00014-EPIC.md)'s eight-TICKET/23-TASK decomposition are accepted/written. The [Common v1.5.0 readiness amendment](../epics/archive/00014-EPIC.md#common-v150-readiness-amendment) clears the former MCP supplier-information holds; unfinished local implementation dependencies remain. Current status and execution priority belong to the [Board](../tasks/BOARD.md). Minimum/ordinary-lane tests and independent feature acceptance remain implementation work; consumer policy is not missing operator input. Combined release/all five frameworks, opt-in runtime paths and unassigned version remain. Next: `/skill:next`, not automatic execution. |
| [Consolidated AccessControl correction batch](archive/maps/access-control-correction-batch-map.md) | Closed | — | WF-029–031 and all planning phases accepted; TICKET-00001 → [TASK-00077](../tasks/archive/00077-TASK.md), [TASK-00078](../tasks/archive/00078-TASK.md), [TASK-00079](../tasks/archive/00079-TASK.md); TICKET-00024 → [TASK-00080](../tasks/archive/00080-TASK.md); TASK-00077–00080 complete and integrated, including merged PR #132; no remaining batch planning/implementation handoff. See the [v0.8.0 Roadmap closeout](https://github.com/johnnickell/fight-access-control/blob/09536e83e95d071a1848b8410637eb22be0781b2/planning/ROADMAP.md#v080-published-release-closeout). |
| [Optional user self-registration for v1.0.0](archive/maps/self-registration-v1-map.md) | Closed | — | [EPIC-00013](../epics/archive/00013-EPIC.md) → [TICKET-00021](../tickets/archive/00021-TICKET.md), [TICKET-00022](../tickets/archive/00022-TICKET.md), [TICKET-00023](../tickets/archive/00023-TICKET.md); [TASK-00073](../tasks/archive/00073-TASK.md) → [TASK-00074](../tasks/archive/00074-TASK.md) → [TASK-00075](../tasks/archive/00075-TASK.md); all planning phases and implementation complete; published in v0.7.0. Consumer enablement/qualification remains separate. |
| [Human credential-delivery expiry cleanup](archive/maps/human-credential-delivery-expiry-map.md) | Closed | — | [EPIC-00012](../epics/archive/00012-EPIC.md) → [TICKET-00020](../tickets/archive/00020-TICKET.md) → [TASK-00072 — Discover and clean expired human credential work](../tasks/archive/00072-TASK.md); decomposition and implementation complete; published in v0.5.0. Consumer qualification remains separate. |
| [Permission-based feature flags](archive/maps/permission-based-feature-flags-map.md) | Closed | — | [EPIC-00010 — Permission-Based Feature Flags](../epics/archive/00010-EPIC.md) |
| [Enforce permission grant tiers for v0.4.0](archive/maps/permission-grant-tiers-v0-4-0-map.md) | Closed | — | [Enforce Permission Grant Tiers](../epics/archive/00008-EPIC.md) |
| [Agent-aware MCP authorization and self-service profile tools](archive/maps/agent-aware-mcp-authorization-map.md) | Closed | — | [EPIC-00005](../epics/archive/00005-EPIC.md); [EPIC-00011 — Agent Profile Tools and Name Management](../epics/archive/00011-EPIC.md) |
| [Recoverable credential delivery](archive/maps/recoverable-credential-delivery-map.md) | Closed | — | [TASK-00037](../tasks/archive/00037-TASK.md) |
| [OpenAPI schema components for v0.2.0](archive/maps/openapi-schema-components-v0-2-0-map.md) | Closed | — | [TASK-00033](../tasks/archive/00033-TASK.md) |
| [Agent HMAC authentication and direct authority](archive/maps/agent-hmac-authentication-map.md) | Closed | — | [TICKET-00002](../tickets/archive/00002-TICKET.md) |

Use `_MAP_TEMPLATE.md` and `tickets/_WAYFINDER_TICKET_TEMPLATE.md` for new work. `research/` holds linked
evidence, never a parallel decision record. Archive only through `../../bin/archive-planning` after a map is Closed,
its decisions are Closed, its frontier is empty, and its implementation handoff is linked.
