# First Super Admin bootstrap

Starting with [v0.13.0](release-0.13.0.md), use `BootstrapSuperAdmin` from a trusted local CLI to prepare a pending
first Super Admin once per installation. The package supplies the operation, not a CLI, persistence adapter, login,
session, or proof that mail arrived. Do not expose bootstrap or its recovery through HTTP, MCP, or general remote
dispatch.

## Wire the local command

The host owns native `access:bootstrap:admin` registration and local operator admission. Admission does not require an application login or Permission grant. Validate the address and select the installation before dispatch. Generate and retain the `UserId` at the entry **before** dispatch; use that same ID in output and inspection. `SystemId` identifies the configured local actor for attribution, not authority. Do not let an input value choose the actor, policy or Roles.

Under [ADR 0012](../planning/adr/0012-v1-compatibility-contract.md), the intended consumer surface is:

- [`BootstrapSuperAdmin`](../src/Domain/AccessControl/Bootstrap/Command/BootstrapSuperAdmin.php) takes `systemId: SystemId`, `userId: UserId`, and `email: EmailAddress`. Its array representation has exactly `system_id`, `user_id`, and `email`, all strings. It contains no activation credential. Serialization is not permission to register a remote route.
- Register [`BootstrapSuperAdminHandler`](../src/Application/AccessControl/Bootstrap/CommandHandler/BootstrapSuperAdminHandler.php) using its `commandRegistration()` on a synchronous CommandBus. Dispatch once; its result is void. Supply the installation's validated `ManagedPolicy`, not payload data, plus the shared repositories, transaction, clock, credential generator and cipher.
- Implement [`BootstrapEvidenceRepository`](../src/Domain/AccessControl/Bootstrap/BootstrapEvidenceRepository.php) with the transaction and retention behavior below. Its `add()` accepts `BootstrapEvidence` with typed `systemId`, `userId`, original `activationDeliveryId` and `occurredAt`. Its eligibility cases are `eligible`, `committed`, `occupied`, `pending`, and `unknown`; only `eligible` permits writes. Neither a status query nor the audit repository supplies this guarantee.
- Use the existing authorized QueryBus and delivery contracts below. Internal implementation details, a host schema, and a remote representation of bootstrap recovery are not promised.

## Hold one authoritative transaction

The package handler opens one outermost `TransactionalUnitOfWork`. The host must not wrap independently committing handlers in an enclosing transaction or acknowledge a savepoint as commit. Use the same PostgreSQL connection and transaction for the guard, evidence, Role and Permission catalogs, User and both Role assignments, and activation grant with encrypted delivery work. A callback failure must never commit its writes. Do not automatically rerun the transaction after an ambiguous commit.

```text
Trusted local CLI -> synchronous CommandBus -> guarded package transaction
  |   Catalog additions + pending User/Role assignments + grant + permanent evidence
  |   Any callback failure -> no committed work
  v
Committed grant -> existing delivery worker -> committed claim -> provider
```

1. `getEligibilityUnderGuard()` acquires an installation-wide transaction-duration guard, then checks the permanent record, any current Super Admin membership (including pending accounts), and any pending bootstrap. Fence all competing paths that can change this answer or the relevant catalog, not just this CLI or one email. Hold it through commit or rollback; preserve the existing repository identity, uniqueness, revision, and reference fences. Missing or unverified installation state is not evidence of eligibility.
2. The package checks the two configured managed Role definitions and only the Permissions they reference. Matching definitions are reused; only missing required definitions are created. An ID, name, ownership, tier or Role grant-list conflict refuses before writes. Use `access:managed:sync` to preview and explicitly resolve catalog drift separately; do not run it inside bootstrap.
3. Stage the pending User, both `ROLE_USER` and `ROLE_SUPER_ADMIN` assignments, a seven-day activation grant and the unique mandatory record in the same transaction. Persist the grant's `isBootstrap()` marker explicitly and hydrate it on the grant's `bootstrap` constructor parameter. Include it in complete-state comparisons, preserve it on replacements, and refuse missing or ambiguous marker state rather than treating bootstrap as an ordinary invitation. The permanent record must survive grant cleanup, absence of optional audit, User deletion, Role changes and restore of the installation. Never overwrite it or cascade-delete it from User or grant storage. A committed record closes bootstrap permanently, even with delivery failure, no activation, or no remaining Super Admin. If recovery of installation data cannot prove whether that record was retained, fence writes and refuse rather than reopening bootstrap.

## Interpret the result safely

| Observation | Host result |
| --- | --- |
| Synchronous dispatch returns normally after commit | Exit zero: “Pending Super Admin prepared” and the original User ID. This does not say a session started, that delivery ran, or that anything arrived. |
| Ineligible or conflicting installation/catalog | Exit nonzero with a safe refusal. The package uses `StateConflict` for expected refusal, including duplicate email or stale Role references. Do not print exception text or database diagnostics. |
| Transaction failed and the host can confirm rollback | Exit nonzero with a safe failure. A confirmed rollback allows a fresh authorized invocation, preferably retaining the original User ID. Recheck the cause and eligibility. |
| Commit outcome cannot be confirmed | Exit nonzero: “Bootstrap may have committed. Inspect this attempt before retrying,” with the original User ID. `BootstrapCommitUncertainException` carries `userId` when the transaction throws after the write callback finished. Do not interpret other transport or process failures as rollback without authoritative proof. |

Do not print raw credentials, ciphertext, activation links, addresses or raw exceptions. At the entry, retain or display the original non-secret User ID so the operator can use it even if the process loses the response.

## Delivery and exact invitation recovery

Bootstrap itself does not invoke the provider or publish a new event. The activation work becomes visible at commit and uses the existing [credential-delivery claim and outcome contract](credential-delivery.md#explicit-claim-and-outcome-transitions). A host can schedule `FindDueCredentialDeliveries` and dispatch `DeliverUserInvitation` with the **exact** User ID and delivery ID it found, or start the same worker explicitly after confirmed commit. A claim commits before the provider is called. The provider receives `ActivationOrigin::PRIVATE_INVITATION` as for other private invitations; it is not a grant of worker authority. Scope worker admission to the authorized operation and exact target. Receipt by the provider does not prove mailbox arrival.

For a separately admitted recovery operation, use the QueryBus with the original `UserId`:

- `GetUserById` gives a safe **current** User snapshot with lifecycle and Role membership, or throws `ResourceNotFound` for absence.
- `FindInvitationDeliveryStatus` gives a safe **current** latest generation, including its exact `ActivationDeliveryId`, origin, delivery status and expiry, or `CredentialDeliveryAbsent`. Use `InvitationDeliveryStatusView::isBootstrap()` in PHP to verify the bootstrap marker; the existing array/wire view does not carry it. Neither Query is a historical commit receipt. Their answers are not one shared snapshot. Absence, an unrelated current generation, or a read failure never proves rollback. Do not recover by searching for a similar email or choosing a different User.

Verify the User is pending and the invitation is the bootstrap generation being recovered. If an earlier delivery ID is already known, do not silently retarget to the newest one; obtain fresh admitted intent for the newly observed generation. When a retained original record is needed, have the host reconcile under its guarded persistence; there is no package historical receipt Query.

For a pending due delivery, use `DeliverUserInvitation` for that exact generation. For recorded retryable failure, `RetryInvitationDelivery` can make the same unexpired work due again. For recorded permanent failure **before** expiry, `ResendInvitationDelivery` revokes the predecessor and creates a fresh grant and delivery with the same User, email and Roles. It gives the successor its own seven-day validity and preserves the bootstrap marker. Supply `expectedActivationDeliveryId` to either recovery Command (`expected_activation_delivery_id` as a UUID string if serialized); omission or mismatch refuses for bootstrap. The unchanged ordinary-invitation forms omit that key. At or after expiry, do not resend or bootstrap again. The host owns escalation, not a second first-account setup. Correcting the address is not a bootstrap recovery operation.

The handler checks expiry after reading the latest generation inside the transaction. The host implementation of `ActivationGrantRepository::replaceWithSuccessor()` must recheck the stored predecessor and expiry with fresh authoritative time at the atomic write decision, under the per-User fence and after any wait that can delay that decision. In PostgreSQL, use a live clock such as `clock_timestamp()` at that boundary, not a transaction- or statement-start timestamp or the handler's revocation time. If expiry is reached or time cannot be verified, refuse without changing either generation. This rule applies only to bootstrap replacement; ordinary resend may still replace an expired, unconsumed and unrevoked grant.

Recovery success does not change the original bootstrap record. Existing retry/resend notifications are post-commit and may fail after the work is durable; inspect the same User and exact invitation rather than replaying blindly. The bootstrap marker and exact recovery payloads are for PHP host composition; no new wire schemas, endpoints or remote admission are supplied.

## Symfony qualification handoff

Pin the exact TASK-00266 package candidate recorded in the Work/delivery evidence, not an unpinned development branch or a stable tag. A local-only candidate becomes fetchable after authorized publication. Keep the current Symfony operator procedure until the exact revision is independently qualified with the native Console command and disposable PostgreSQL. In that qualification:

1. Check local admission and denial from every alternate entry, safe exit and output, and no remote registration.
2. Race different emails on separate PostgreSQL connections and verify only one installation record and complete pending outcome can commit. Check the shared guard also against competing eligible writers, catalog conflicts and unknown state.
3. Inject a late write failure, verify every write rolled back and no delivery began, then rerun. Separately lose the real commit acknowledgement and verify nonzero output preserves the original User ID without a rollback claim. Reconcile the exact attempt through the two current QueryBus reads and guarded persistence where necessary.
4. Exercise post-commit delivery failure, same-invitation retry, permanent-failure replacement, stale and expired refusal, and retention of the closure record even if the original Super Admin is gone. Hold the PostgreSQL write fence until the target expires while resend is waiting; verify refusal leaves both the predecessor and generation count unchanged. Move the native recovery caller off the staged progress adapter only after verifying parity.

Package tests model persistence, transaction and delivery boundaries. They do not qualify PostgreSQL contention or acknowledgement loss, native CLI admission, installed authority, any host cutover, or release readiness. See [TICKET-00066](../planning/tickets/00066-TICKET.md#host-adoption-handoffs) for later host ownership.
