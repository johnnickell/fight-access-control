---
id: TICKET-00066
epic: EPIC-00022
title: Bootstrap the first Super Admin through one shared command
status: ready-for-agent
---

# Bootstrap the first Super Admin through one shared command

## Problem and Outcome

Hosts coordinate first-admin setup differently. An operator using a trusted local CLI should be able to prepare the first Super Admin through one shared AccessControl operation, without an existing application login. The result is a pending account, not an active session or proof that an invitation arrived.

Use the approved [bootstrap baseline](../starter-api-and-adapters.md#bootstrap-reviewer-walkthrough) and [Permission matrix](../permission-matrix.md#v1-cli-and-mcp-exposure). The once-per-installation decision supersedes the EPIC’s earlier allowance to bootstrap again after the original Super Admin is gone.

## Requirements

1. **Trusted local entry.** The host exposes `access:bootstrap:admin` through its native CLI, validates operator input, and dispatches the void `BootstrapSuperAdmin` Command. The host enforces local admission without an application login or Permission grant. `SystemId` is attribution, not authority. Do not expose bootstrap through HTTP, MCP, or general remote dispatch. AccessControl validates typed inputs and business state.
2. **One durable outcome.** AccessControl owns the operation; the host owns native wiring and PostgreSQL persistence. Hold the eligibility guard through commit. Refuse if bootstrap is already committed, a Super Admin or pending bootstrap exists, or eligibility cannot be established. Commit the pending User, `ROLE_USER` and `ROLE_SUPER_ADMIN` memberships, activation grant, and required bootstrap evidence in one transaction. Create only missing managed definitions needed for those Roles. Refuse catalog conflicts without writes; reconcile them separately through managed sync. Required bootstrap evidence is not optional audit. A committed attempt permanently closes bootstrap, even if delivery or activation fails or the original Super Admin is gone.
3. **Safe delivery and recovery.** External delivery follows commit, never rollback. A confirmed rollback permits a rerun. If the commit result is uncertain, exit nonzero, give the original `UserId`, and warn that the write may have committed. Use `GetUserById` and `FindInvitationDeliveryStatus` through the QueryBus to inspect current state, not as a historical receipt or proof of rollback. Bind bootstrap retry or resend to the exact pending invitation. After recorded permanent delivery failure, permit replacement before expiry under the approved rules: revoke the predecessor and keep the same User, address, and Roles. Do not print credentials or claim mail arrived.
4. **Qualify before cutover.** Settle and document the package’s public command, outcome, failure, persistence, and recovery promises under [ADR 0012](../adr/0012-v1-compatibility-contract.md). Qualify Symfony first with native CLI wiring and real PostgreSQL. Plan separately owned adoption for Slim, Laravel, Yii, CodeIgniter, and Fight Agent OS, coordinating Slim and Agent OS in this slice. Their guidance already records the atomic replacement; runtime adoption is separate. Keep current operator procedures until each owner verifies parity, moves remaining callers, and updates its runbook. Package inclusion and Symfony qualification are required for the initial v1 tag; full downstream rollout is not.

## Exclusions

No redesign of ordinary invitations, later Super Admin appointment, or recovery for an existing Super Admin. No migration of unfinished pre-alpha attempts, changes to installed authority, UI or OpenAPI additions, or release work. No new public event feed or delivery transport; existing credential delivery remains separate from the bootstrap transaction.

## Host Adoption Handoffs

[TASK-00266](../tasks/00266-TASK.md) owns the package candidate. Each host owns its adoption TASK, PR, and evidence; the local child list does not track downstream completion. Host records and implementation are not authorized by this decomposition. Link each owner’s accepted record and evidence here when available.

| Host | Prerequisite | Adoption outcome |
| --- | --- | --- |
| Symfony | Installable candidate from TASK-00266 | Qualify native Console and real PostgreSQL first. Replace the staged flow and move invitation recovery to the shared status contract before removing its old progress adapter. Record the exact qualified revision. |
| Slim | Qualified Symfony reference and approved revision to Slim’s scope | Revise [Slim TASK-00038](https://github.com/johnnickell/project-slim/blob/affbec6ef8aa17d8e0ea65b79f90de0c0d7b65ef/planning/tasks/00038-TASK.md#adoption-hold) rather than duplicate it. Replace bootstrap coordination; keep Role reads that still serve other callers. |
| Fight Agent OS | Qualified Symfony reference | Replace staged Super Admin bootstrap without changing ordinary invitation or Role assignment. Coordinate the cutover with Slim without a dependency between the two. |
| Laravel | Qualified Symfony reference | Adopt through Artisan and retire local progress orchestration after proving operator confirmation and recovery for the original User. |
| Yii | Qualified Symfony reference | Adopt through native Console and move the invitation worker off the reservation gate before retiring it. Verify that the replacement does not broaden worker authority. |
| CodeIgniter | Qualified Symfony reference | Adopt through Spark and preserve local-only admission, coupled PostgreSQL writes, and post-commit delivery. |

Each host Engineer runs the shared acceptance scenarios on its actual CLI and disposable PostgreSQL. Independent Review checks the cutover and remaining callers. Independent QA exercises contention, rollback, lost commit acknowledgement, and delivery failure with exact-invitation recovery. Preserve the current operator procedure until that owner proves parity and updates the runbook. Package tests and local ticket status are not host qualification or v1 readiness evidence.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 2 | [TASK-00266](../tasks/00266-TASK.md) | Ship atomic BootstrapSuperAdmin in AccessControl | ready-for-agent |
## Acceptance Evidence

- [ ] Package checks show the full committed state, refusal without writes on ineligible or conflicting state, full rollback on a write failure, and delivery only after commit.
- [ ] Symfony and each adopting host show native CLI admission and safe output, no remote entry, and real PostgreSQL contention where competing attempts with different emails cannot both commit.
- [ ] Host checks cover confirmed rollback and rerun, a lost commit acknowledgement and exact-target inspection, and permanent delivery failure with safe replacement. None reopens bootstrap after a commit or exposes credentials.
- [ ] Document the public contract and record adoption evidence per host, including which callers moved, which safeguards remain, and any gaps. Do not use package tests or guidance changes as proof of host adoption.
