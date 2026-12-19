---
id: TICKET-00078
epic: EPIC-00022
title: Reconcile starter HTTP admission and response contracts
status: needs-triage
---

# Reconcile starter HTTP admission and response contracts

## Outcome

Hosts use their native HTTP entry points while clients receive the same approved AccessControl behavior, authorization boundaries and safe responses.

## Acceptance evidence

- Keep route-level input, admission, persistence effects and responses in each use-case TASK. Create a separate HTTP TASK only for an independently verifiable shared concern, such as a common admission or response contract; do not repeat qualification of all endpoints.
- Apply the [API baseline](../starter-api-and-adapters.md), [HTTP standard](../../docs/engineering/standards/HTTP.md) and [compatibility ADR](../adr/0012-v1-compatibility-contract.md). Verify only explicit framework combinations. Where no shared gap remains, record the route-owned evidence instead of requiring another test pass.
- Do not add HTTP equivalents to CLI-only operations. Private OpenAPI access belongs to [TICKET-00076](00076-TICKET.md). Scope and number any shared TASKs after the use-case owners have mapped their evidence.

## Child Tasks

No Tasks recorded.
