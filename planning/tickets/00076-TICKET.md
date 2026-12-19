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

Planned TASK priorities 90–92: list scoped audit evidence; filter audit evidence by actor; read private API documentation.

## Acceptance evidence

- Under the [Permission matrix](../permission-matrix.md), prove pagination, exact read scope, separate installation-wide authority, actor identity by type and ID, and no credential disclosure. Actor filters describe actions performed by that actor, not actions against the actor. Audit writes stay in the originating operation.
- Verify opt-in private Swagger/OpenAPI composition and `READ_SWAGGER` at the documentation entry point. Schemas reflect qualified HTTP behavior; documentation access grants no endpoint authority.
- MCP audit exposure belongs to [TICKET-00079](00079-TICKET.md). No general realtime audit feed.

## Child Tasks

No Tasks recorded.
