---
id: TICKET-00078
epic: EPIC-00022
title: Reconcile starter HTTP admission and response contracts
status: needs-triage
---

# Reconcile starter HTTP admission and response contracts

## Outcome

Hosts use their native HTTP entry points while clients receive the same approved AccessControl behavior, authorization boundaries and safe responses.

## Use cases

TASK priorities 109–111: native HTTP Permission admission; safe ordinary HTTP error responses; browser-safe validation metadata.

## Acceptance evidence

- Keep route-level input, admission, persistence effects and responses in each use-case TASK. Create a separate HTTP TASK only for an independently verifiable shared concern, such as a common admission or response contract; do not repeat qualification of all endpoints.
- Apply the [API baseline](../starter-api-and-adapters.md), [HTTP standard](../../docs/engineering/standards/HTTP.md) and [compatibility ADR](../adr/0012-v1-compatibility-contract.md). Verify only explicit framework combinations. Where no shared gap remains, record the route-owned evidence instead of requiring another test pass.
- Before running new host checks, map existing route and adapter evidence to the shared contract. Independent Review checks ownership, compatibility and the approved boundaries. Independent QA exercises representative native requests and the specific uncovered risks. Run focused checks and the owning `./bin/build` for implementation changes. Record exact revisions, reusable evidence and separately owned follow-ups.
- Do not add HTTP equivalents to CLI-only operations or a Mercure feed. Private OpenAPI access belongs to [TICKET-00076](00076-TICKET.md).

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 109 | [TASK-00385](../tasks/00385-TASK.md) | Qualify shared native HTTP Permission admission | needs-triage |
| 110 | [TASK-00386](../tasks/00386-TASK.md) | Qualify shared safe HTTP error responses | needs-triage |
| 111 | [TASK-00387](../tasks/00387-TASK.md) | Qualify browser-safe validation metadata | needs-triage |
