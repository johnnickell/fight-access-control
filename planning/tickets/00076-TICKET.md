---
id: TICKET-00076
epic: EPIC-00022
title: Qualify audit evidence reads and private API documentation
status: needs-triage
---

# Qualify audit evidence reads and private API documentation

## Outcome

An authorized caller can read bounded audit evidence or private API documentation through the approved host surfaces, without either read granting access to unrelated operations.

## Use cases

TASK priorities 90–92: list scoped audit evidence; filter audit evidence by actor; read private API documentation.

## Acceptance evidence

- Under the [Permission matrix](../permission-matrix.md), prove pagination, exact read scope, separate installation-wide authority, actor identity by type and ID, and no credential disclosure. Actor filters describe actions performed by that actor, not actions against the actor. Audit writes stay in the originating operation.
- Verify opt-in private Swagger/OpenAPI composition and `READ_SWAGGER` at the documentation entry point. Schemas reflect qualified HTTP behavior; documentation access grants no endpoint authority.
- Independent Review checks scope, safe fields, authorization and compatibility. Independent QA verifies applicable host routes with synthetic audit records, including denied scope and documentation opt-out. Run focused checks and the owning `./bin/build` for implementation changes. Record exact package and host revisions, reusable evidence and linked follow-ups on each TASK.
- MCP audit exposure belongs to [TICKET-00079](00079-TICKET.md). No general realtime audit feed.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 90 | [TASK-00366](../tasks/00366-TASK.md) | Qualify and align listing scoped audit evidence | needs-triage |
| 91 | [TASK-00367](../tasks/00367-TASK.md) | Qualify and align filtering audit evidence by actor | needs-triage |
| 92 | [TASK-00368](../tasks/00368-TASK.md) | Qualify and align reading private API documentation | needs-triage |
