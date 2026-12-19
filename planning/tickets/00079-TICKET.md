---
id: TICKET-00079
epic: EPIC-00022
title: Qualify approved AccessControl tools over MCP
status: needs-triage
---

# Qualify approved AccessControl tools over MCP

## Outcome

Hosts can opt in to individual approved tools. An authorized Agent can invoke an enabled tool against the exact permitted target, while omitted tools cannot be discovered or invoked.

## Acceptance evidence

- Derive the tool inventory from the [Permission matrix](../permission-matrix.md#v1-cli-and-mcp-exposure), not every HTTP route. Decompose into independently verifiable tools or cohesive tool groups after their underlying use-case contracts are known.
- Prove discovery and invocation for allowed tools, refusal without current authority or exact-target access, absence of unregistered tools, attributable audit and safe results. Registration itself grants no Permission. Use established authentication and authorization components.
- Bootstrap, managed policy, Feature deployment and private API documentation are not MCP tools. Do not infer general remote dispatch, live disclosure, or a release decision.

## Child Tasks

No Tasks recorded.
