---
id: TICKET-00077
epic: EPIC-00022
title: Qualify credential delivery workers and maintenance operations
status: needs-triage
---

# Qualify credential delivery workers and maintenance operations

## Outcome

Host workers and schedulers deliver and recover eligible committed credential work without depending on a successful queue wake-up or an application User's authority.

## Use cases

Start after priority 92. Before assigning TASK numbers, inventory distinct delivery, due-work recovery, expiry, and cleanup operations in the [human](../../docs/credential-delivery.md) and [Agent](../../docs/agent-credential-delivery.md) contracts. Give each independently observable operation a TASK; do not create one per queue adapter or combine unrelated maintenance effects. Allocate later integration priorities after this count is known.

## Acceptance evidence

- Verify narrow System authority, exact work claiming, transaction and provider-call boundaries, lost wake-ups, retries, lease takeover, expiry and secret-free diagnostics. Do not claim exactly-once external delivery.
- Verify the [starter runtime baseline](../starter-api-and-adapters.md#starter-background-runtime) through actual host scheduling and worker configuration. Reuse evidence from the originating use case where it already proves this runtime contract.
- Keep manual user/operator requests with their originating use cases. No new transport, broker, UI or realtime publication is required by this ticket.

## Child Tasks

No Tasks recorded.
