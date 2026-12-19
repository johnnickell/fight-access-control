---
id: TICKET-00074
epic: EPIC-00022
title: Qualify Agent identity, lifecycle, credentials and direct grants
status: needs-triage
---

# Qualify Agent identity, lifecycle, credentials and direct grants

## Outcome

A host authenticates Agents through the supported package contract. Authorized callers can administer exact Agents and recover credential operations without returning credentials on an administration surface.

## Use cases

Planned TASK priorities 62–79, in order: provision an Agent; check credential-operation status; authenticate an Agent; read and update own Agent profile; list and read Agents; update Agent metadata; rotate and revoke credentials; delete and restore an Agent; issue a fresh credential; view, grant, revoke and replace direct Permissions; list credential-operation history.

## Acceptance evidence

- Follow the [Permission matrix](../permission-matrix.md) and [Agent integration guide](../../docs/agent-integration.md). Verify exact caller and target scope, explicit delegation, protected own grants, and approved metadata fields. Preserve the established authentication and credential boundaries.
- Prove durable outcomes, safe delivery and recovery, current authority after revocation or deletion, and fresh issuance without reviving an old credential on restore. Status and history must be bounded, authorized and free of credential material. Verify applicable audit and atomic confirmed assignment changes.
- Tool registration and MCP evidence belong to [TICKET-00079](00079-TICKET.md), including the MCP-only own-profile paths. No new Agent administration CLI or live disclosure scope is inferred.

## Child Tasks

No Tasks recorded.
