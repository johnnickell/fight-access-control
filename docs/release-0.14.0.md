# v0.14.0 release and integration overview

**Prepared on 2027-01-01 (UTC); not yet published.** This breaking pre-v1 minor follows
[v0.13.0](release-0.13.0.md). PHP 8.5+ and Fight Common `^2.0.0` remain required.

## Before upgrading

- **Ordinary invitations:** Wire the required `AuditEvidenceRepository`, `ManagedPolicy`, and `RoleRepository` into
  `InvitePendingUserHandler`. Reconcile the configured managed `ROLE_USER` before inviting. The User repository
  must fence that Role reference through commit; the pending User, initial membership, activation grant, queued
  delivery and mandatory audit commit together. Remove any host follow-up Role write and audit lookup used to infer
  success. `USER_INVITED` evidence now requires initial assignment revision `1`; revision `0` is outside the
  current contract. There is no package migration. Command and Event payloads are unchanged. See the
  [invitation composition contract](user-lifecycle-contracts.md#ordinary-invitation-composition).
- **Bootstrap eligibility:** Under the installation guard, check the authoritative User store. Any existing User
  blocks first-account bootstrap, regardless of Role or status. An empty store is not sufficient if there is a
  permanent record, pending bootstrap, restore block, or unknown installation state. Hosts must enforce this in
  the [bootstrap storage adapter](super-admin-bootstrap.md#hold-one-authoritative-transaction).

## Evidence and consumer checks

[TASK-00269](../planning/tasks/00269-TASK.md#completion-notes) records independent package review, behavioral QA,
and the full local build for the invitation change. Those tests use modeled storage and delivery. Each adopting
host still needs to verify `INVITE_USERS` admission, email-only input, single dispatch, real transaction fences,
rollback, safe recovery with the original User ID after an uncertain commit, and post-commit delivery. Bootstrap
hosts must verify the installation guard against competing writes. This candidate does not qualify host adapters,
MCP, realtime behavior, or deployment.

Maintainers now use the shared [TASK lifecycle and check selector](engineering/LOCAL_TOOLING.md) for managed
checkouts. This does not change consumer dependencies.

Independent acceptance of the release content and certification of the exact release merge on `main` remain
pending. No signed tag, GitHub release or Packagist publication is claimed here.
