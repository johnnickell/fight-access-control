# First Super Admin bootstrap

Use `BootstrapSuperAdmin`, introduced in [v0.13.0](release-0.13.0.md), from a trusted local CLI to prepare the
installation's first User as a pending Super Admin. The package supplies the operation, not a CLI, persistence
adapter, login, session, or proof that mail arrived. Do not expose bootstrap or its recovery through HTTP, MCP,
or general remote dispatch.

## Wire the local command

Hosts register the commands in their native console and use these same forms in help and examples:

```text
access:bootstrap:admin EMAIL --confirm
access:bootstrap:invitation USER_ID
access:bootstrap:invitation USER_ID retry DELIVERY_ID --confirm
access:bootstrap:invitation USER_ID resend DELIVERY_ID --confirm
```

The host admits a trusted local operator without requiring an application login or Permission grant. Require
`--confirm` for setup and recovery writes, not inspection. Setup takes only `EMAIL` and `--confirm`. Validate
the address and resolve the configured installation before dispatch. Generate and retain the `UserId` at the
entry **before** dispatch; use that same ID in output and inspection. `SystemId` identifies the configured
local actor for attribution, not authority. Do not let an input value choose the actor, policy or Roles.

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

1. The host's `getEligibilityUnderGuard()` acquires an installation-wide guard and reads the authoritative User store under it. Any User occupies the installation, including a lone ordinary User with a different email, regardless of Role or status. Use `OCCUPIED` for User occupancy; the handler already refuses it before writes. Do not promote an existing User or infer their permissions. Fence every competing path that can change eligibility or the relevant catalog, not just this CLI or one email. Hold the guard through commit or rollback and preserve the existing identity, uniqueness, revision and reference fences. An empty User store cannot override a permanent record, pending bootstrap, unknown installation state or existing restore block.
2. The package checks the two configured managed Role definitions and only the Permissions they reference. Matching definitions are reused; only missing required definitions are created. An ID, name, ownership, tier or Role grant-list conflict refuses before writes. Use `access:managed:sync` to preview and explicitly resolve catalog drift separately; do not run it inside bootstrap.
3. Stage the pending User, both `ROLE_USER` and `ROLE_SUPER_ADMIN` assignments, a seven-day activation grant and the unique mandatory record in the same transaction. Persist the grant's `isBootstrap()` marker explicitly and hydrate it on the grant's `bootstrap` constructor parameter. Include it in complete-state comparisons, preserve it on replacements, and refuse missing or ambiguous marker state rather than treating bootstrap as an ordinary invitation. The permanent record must survive grant cleanup, absence of optional audit, User deletion, Role changes and restore of the installation. Never overwrite it or cascade-delete it from User or grant storage. A committed record closes bootstrap permanently, even with delivery failure, no activation, or deletion of the original User. If recovery of installation data cannot prove whether that record was retained, fence writes and refuse rather than reopening bootstrap.

## Interpret the result safely

| Observation | Host result |
| --- | --- |
| Synchronous dispatch returns normally after commit | Exit zero: “Pending Super Admin prepared” and the original User ID. This does not say a session started, that delivery ran, or that anything arrived. |
| Ineligible or conflicting installation/catalog | Exit nonzero with a safe refusal, such as “Bootstrap setup is closed” for ineligibility. Do not claim that an existing User is a Super Admin or has any other Role. The package uses `StateConflict` for expected refusal, including duplicate email or stale Role references. Do not print exception text or database diagnostics. |
| Transaction failed and the host can confirm rollback | Exit nonzero with a safe failure. A confirmed rollback allows a fresh authorized invocation, preferably retaining the original User ID. Recheck the cause and eligibility. |
| Commit outcome cannot be confirmed | Exit nonzero: “Bootstrap may have committed. Inspect this attempt before retrying,” with the original User ID. `BootstrapCommitUncertainException` carries `userId` when the transaction throws after the write callback finished. Do not interpret other transport or process failures as rollback without authoritative proof. |

Do not print raw credentials, ciphertext, activation links, addresses or raw exceptions. At the entry, retain or display the original non-secret User ID so the operator can use it even if the process loses the response.

## Delivery and exact invitation recovery

Bootstrap itself does not invoke the provider or publish a new event. The activation work becomes visible at commit and uses the existing [credential-delivery claim and outcome contract](credential-delivery.md#explicit-claim-and-outcome-transitions). A host can schedule `FindDueCredentialDeliveries` and dispatch `DeliverUserInvitation` with the **exact** User ID and delivery ID it found, or start the same worker explicitly after confirmed commit. A claim commits before the provider is called. The provider receives `ActivationOrigin::PRIVATE_INVITATION` as for other private invitations; it is not a grant of worker authority. Scope worker admission to the authorized operation and exact target. Receipt by the provider does not prove mailbox arrival.

For `access:bootstrap:invitation USER_ID`, admit inspection separately and use the QueryBus with the original
`UserId`:

- `GetUserById` gives a safe **current** User snapshot with lifecycle and Role membership, or throws `ResourceNotFound` for absence.
- `FindInvitationDeliveryStatus` gives a safe **current** latest generation, including its exact `ActivationDeliveryId`, origin, delivery status and expiry, or `CredentialDeliveryAbsent`. Use `InvitationDeliveryStatusView::isBootstrap()` in PHP to verify the bootstrap marker; the existing array/wire view does not carry it. Neither Query is a historical commit receipt. Their answers are not one shared snapshot. Absence, an unrelated current generation, or a read failure never proves rollback. Do not recover by searching for a similar email or choosing a different User.

Show current User and invitation state as current, not as proof of the original outcome. If historical evidence
is needed, reconcile the original record through guarded host persistence; there is no package historical receipt
Query. A replacement's current delivery ID need not match the original ID in the record.

For a recovery write, the host admits the action and exact target, verifies that the User is pending and that the
current invitation is marked for bootstrap, then dispatches the corresponding Command:

- `retry` uses `RetryInvitationDelivery` to make the same unexpired generation due again after recorded retryable
  failure. A pending due delivery needs the existing `DeliverUserInvitation` worker, not a retry request.
- `resend` uses `ResendInvitationDelivery` only after recorded permanent failure **before** expiry. It revokes the
  predecessor and creates a fresh grant and delivery for the same User and email without changing their Roles.
  The successor has its own seven-day validity and preserves the bootstrap marker.

Pass `DELIVERY_ID` unchanged as `expectedActivationDeliveryId` (`expected_activation_delivery_id` as a UUID string
if serialized). The package checks the current generation inside the write transaction: an omitted or stale ID
refuses bootstrap recovery. Do not silently retarget; obtain fresh admitted intent for a newly observed generation.
Ordinary-invitation forms still omit that key. At or after expiry, do not retry, resend or bootstrap again. The host
owns escalation, not a second first-account setup. Correcting the address is not a bootstrap recovery operation.

The handler checks expiry after reading the latest generation inside the transaction. The host implementation of `ActivationGrantRepository::replaceWithSuccessor()` must recheck the stored predecessor and expiry with fresh authoritative time at the atomic write decision, under the per-User fence and after any wait that can delay that decision. In PostgreSQL, use a live clock such as `clock_timestamp()` at that boundary, not a transaction- or statement-start timestamp or the handler's revocation time. If expiry is reached or time cannot be verified, refuse without changing either generation. This rule applies only to bootstrap replacement; ordinary resend may still replace an expired, unconsumed and unrevoked grant.

A successful retry or resend means the delivery work committed. If the host registers the optional synchronous
`InvitationDeliverySubscriber`, it can attempt delivery after commit and before the recovery command returns.
Success does not prove that mail arrived or that the User activated. Recovery does not change the original
bootstrap record. A post-commit notification can fail after the work is durable; inspect the same User and
exact invitation rather than replaying blindly. The bootstrap marker and exact recovery payloads are for PHP
host composition; no new wire schemas, endpoints or remote admission are supplied.

## Symfony qualification handoff

Use Common v2.0.0 and AccessControl v0.13.0 with the starter’s native Console command and PostgreSQL store. Confirm local setup creates one pending Super Admin and refuses a second setup. Delivery follows commit.

Catch errors and show a useful message without exposing credentials or private links. If the outcome is uncertain, keep the original User ID for inspection. Recovery targets the original User and eligible invitation.

Keep the existing operator procedure until the host verifies its wiring and moves the remaining callers. See [TICKET-00066](../planning/tickets/00066-TICKET.md#host-adoption-handoffs) for host ownership.
