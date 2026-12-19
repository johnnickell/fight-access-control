---
id: TICKET-00079
epic: EPIC-00022
title: Qualify approved AccessControl tools over MCP
status: needs-triage
---

# Qualify approved AccessControl tools over MCP

## Outcome

Hosts can opt in to individual approved tools. An authorized Agent can invoke an enabled tool against the exact permitted target, while omitted tools cannot be discovered or invoked.

## Use cases

TASK priorities 112–126 cover the 30 tools named in the [Permission matrix](../permission-matrix.md#v1-cli-and-mcp-exposure). Grouping related tools for qualification does not change per-tool registration. Block only on missing or incomplete shared behavior, not the equivalent HTTP route.

## Acceptance evidence
- Use the real registry and invoker. For each enabled tool, verify authorized discovery and invocation, refusal without current Permission or exact-target access, safe results and attributable writes. Omit each tool and verify it can neither be discovered nor invoked. Registration itself grants no Permission. Use established authentication and authorization components and preserve MCP error handling.
- Independent Review checks the tool schemas, authority, attribution and results. Independent QA exercises the actual host composition with synthetic data, using Symfony first. Record exact package and host revisions and separately owned follow-ups; unverified hosts do not pass. Run focused checks and the owning `./bin/build` for implementation changes.
- Bootstrap, managed policy, Feature deployment and private API documentation are not MCP tools. Do not infer general remote dispatch, live disclosure, or a release decision.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 112 | [TASK-00388](../tasks/00388-TASK.md) | Qualify the own-Agent profile tools over MCP | needs-triage |
| 113 | [TASK-00389](../tasks/00389-TASK.md) | Qualify ordinary User invitation over MCP | needs-triage |
| 114 | [TASK-00390](../tasks/00390-TASK.md) | Qualify invitation delivery recovery tools over MCP | needs-triage |
| 115 | [TASK-00391](../tasks/00391-TASK.md) | Qualify pending-registration tools over MCP | needs-triage |
| 116 | [TASK-00392](../tasks/00392-TASK.md) | Qualify Agent list and detail tools over MCP | needs-triage |
| 117 | [TASK-00393](../tasks/00393-TASK.md) | Qualify Agent metadata update over MCP | needs-triage |
| 118 | [TASK-00394](../tasks/00394-TASK.md) | Qualify Agent provisioning and its status over MCP | needs-triage |
| 119 | [TASK-00395](../tasks/00395-TASK.md) | Qualify Agent credential rotation and its status over MCP | needs-triage |
| 120 | [TASK-00396](../tasks/00396-TASK.md) | Qualify Agent credential revocation over MCP | needs-triage |
| 121 | [TASK-00397](../tasks/00397-TASK.md) | Qualify fresh Agent credential issuance over MCP | needs-triage |
| 122 | [TASK-00398](../tasks/00398-TASK.md) | Qualify Agent deletion and restoration over MCP | needs-triage |
| 123 | [TASK-00399](../tasks/00399-TASK.md) | Qualify direct Agent grant management over MCP | needs-triage |
| 124 | [TASK-00400](../tasks/00400-TASK.md) | Qualify Feature list and detail tools over MCP | needs-triage |
| 125 | [TASK-00401](../tasks/00401-TASK.md) | Qualify Feature management tools over MCP | needs-triage |
| 126 | [TASK-00402](../tasks/00402-TASK.md) | Qualify scoped audit evidence over MCP | needs-triage |
