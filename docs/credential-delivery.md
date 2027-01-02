# Current User credential-delivery contract

Invitation, password-reset and email-change grants own recoverable, provider-neutral delivery. Only this current
pre-v1 contract is supported under [ADR 0011](../planning/adr/0011-pre-v1-current-contract-only.md). There is no
historical signature, row conversion or migration/backfill obligation. The old transport-confirmation Command
and inferred claim/outcome calling forms are not supported. Current transaction, recovery, idempotency and stale-state
rules still apply. This contract does not authorize a consumer upgrade, data reset or deployment.

## Planned starter composition

The [starter worker baseline](../planning/starter-api-and-adapters.md#starter-background-runtime) separates durable issuance
from external delivery. Hosts schedule bounded discovery of committed due and expired work even if a queue wake-up is lost.
Scale worker processes independently of the schedule. The transport can accelerate delivery, but cannot replace durable
work discovery. A failed delivery attempt must not turn confirmed issuance into an HTTP failure or a claim that mail arrived.

The [starter invitation API](../planning/starter-api-and-adapters.md#api-route-decisions) plans generation-checked address
correction using the reviewed delivery ID. The check must hold through the correction transaction. That is a planned
handler change, not a claim that current `CorrectPendingInvitation` accepts a delivery ID.

## Request and worker contracts (Unreleased)

The eleven human request/delivery/retry/resend/cancellation/expiry handlers remain registered **void** Commands.
Consumers protect every worker and alternate entry point; actor IDs, stored origin and status are not grants.
Unknown/ineligible password-reset requests still complete without work or an existence signal. Ordinary stale,
early or terminal expiry dispatch remains a no-op; email expiry still releases only its exact reservation in every
supported account state. These Command changes introduce no new Query, subscriber or admission policy.
Invitation audit composition is explicitly optional as described below, as are password-reset request/delivery/expiry
and email-change request/cancellation/delivery/expiry audit.

Use Common Application `StateConflict` for known request/state/CAS/claim/lease refusals and invitation retry/resend
refusals. Email request/cancellation use `ResourceNotFound` for an absent requested User and `PermissionDenied`
for the authorization port's declared administrative denial. Domain transition exceptions remain inward; handlers
translate only the specific transition/authorization call they own. They do not classify by diagnostic text or
wrap repository, clock, transaction, audit or publication faults as ordinary refusals. Broken lookup identity,
delivery correlation and unchanged-revision claim promises are internal faults, not missing work or retry success.
Update catches directly; no old exception facade or compatibility mode is supplied. These are breaking pre-v1 PHP
caller-contract changes, not a selected release/version.

Claims and outcomes still use separate transactions with complete-state CAS. Password reset validates current
User recovery authority before grant access in both phases. The owned callback results are locally annotated with
their actual Event/ID/nullable result; native UoW remains mixed, with no replacement wrapper or generic prerequisite.
At outcome, both grant lookups must match the complete committed claim, including grant metadata and delivery state.
A mismatch at the same revision is an internal repository fault; the worker writes neither an outcome nor audit.
A different grant ID for the same committed delivery is also a repository fault: a real successor has a new delivery ID.
Decryption and provider calls
remain outside transactions: their throwables deliberately become secret-free `UNEXPECTED_PROVIDER` retry outcomes.
Workers check the same committed claim before decryption and again just before calling the provider. If the
claim expires during decryption, the worker reports a stale-claim conflict without calling the provider or recording
a provider failure. This check cannot stop a send already in flight. Clock faults are internal. Real revision,
generation, authority or lease changes cannot acknowledge a successor or revive cancelled work. Late external mail
and lost acknowledgements retain at-least-once identity/recovery semantics, never exactly-once delivery.

Cancellation matches the grant's exact User/destination/reservation revision, not email equality alone. The reset
revocation helper validates its requested User before issued/terminal decisions and retains the caller-owned User
fence/transaction; its lifecycle/password/confirmation callers retain their own synchronous failure policies.
Confirmed state remains authoritative when post-commit publication throws. Failure notifications keep constant safe
text and cannot replace the primary fault; consumers must still sanitize rethrown diagnostics.

Provider outcomes remain the three-case enum. Internal attempt results have only four factory combinations:
delivered/null, retryable/RETRYABLE_PROVIDER, permanent/PERMANENT_PROVIDER and retryable/UNEXPECTED_PROVIDER.
Invocation purpose is restricted to activation/password_reset/email_change, with stored activation origin only for
activation. The opaque stable delivery ID is not newly restricted to UUID syntax. Invocation material stays redacted
and non-serializable (`__serialize(): never`). Cipher implementations must mark raw plaintext parameters sensitive;
PHP does not inherit the interface's parameter attribute. Keys, provider mechanisms and concrete trace/log safety
remain consumer-owned and require separate qualification.

`HumanCredentialContractTest`, `HumanCredentialCompositionTest` and the existing family/recovery/expiry/failure
suites exercise these boundaries. Static fixtures and focused level-8 analysis qualify the owned contracts, not
Common generic bus inference. Actual tagged minimum/ordinary routing and safe HTTP composition are recorded in
TASK-00138's ignored Work evidence; HTTP maps deliberate 403/404/409 intent and keeps unknown/internal faults 500.
MCP/OAuth mapping and real consumer storage/provider/worker qualification remain separate.

## Atomic email-change notification intent (Unreleased)

`RequestEmailChangeHandler` (through the registered Command) and `EmailChangeConfirmation::confirmEmail()`
accept an optional `emailChangeTransitionParticipant: $participant` constructor argument. Bind the consumer's
implementation of `EmailChangeTransitionParticipant` to **both** use cases when both notices are required.
Each owner is configured separately. Omitted or explicit `null` performs no consumer intent write and promises
no durable request/completion notice; it still performs the normal package transition and configured audit.
No notification infrastructure is required for package-only composition.

```text
Request Command / synchronous confirmation
    |
    v
AccessControl transaction owner (one actual connection and UoW)
    |---> stage fenced User + grant/delivery writes (+ reset/session invalidation on confirmation)
    |---> configured consumer stages protected notification intent on that same transaction
    |---> stage enabled audit
    `---> commit; only after acknowledgement, publish existing success Event

Consumer delivery and recovery use committed intent, outside this flow.
```

`stage(EmailChangeTransition $transition)` runs after the business writes and their fences succeed, before enabled
audit and commit. The consumer writer must use the actual active connection and unit of work used by the package
repositories and enabled audit. Merely injecting the same abstraction, using the same database with another
connection, or running a separate/nested transaction is not sufficient. The writer returns only after all required
intent is staged, or throws an internal write fault. It must not publish, send mail, schedule external work, or
commit independently. Consumers own intent storage, protected recipient handling, uniqueness, scheduling, templates,
provider delivery and recovery. Verify actual rollback and commit with the consumer adapters before enabling the journey.

Read the transition facts with `getUserId()`, `getGrantId()`, `getReservationRevision()`, `getStage()`
(`REQUESTED` or `CONFIRMED`), `getOccurredAt()` (trusted reservation or confirmation time), and `getOrigin()`.
On confirmation, stage means that valid purpose-bound credential proof was accepted; possession identifies no human.
`getConfirmationActorId()` returns separately supplied trusted attribution (nullable when audit is off), never
inferred from the target or original requester. Do not put these protected facts in public messages, safe Views,
audit or logs.
The participant receives no raw credential, digest, ciphertext, link or provider diagnostics.

Persist/hydrate the required `EmailChangeRequestOrigin` on each `EmailChangeGrant`, even without participation:
store its requester `UserId` from `getRequesterId()` and canonical old mailbox from `getOldMailbox()` together
with the immutable reservation revision and grant identity. `EmailChangeGrant::issue()` requires the origin after
the reservation revision. Repository mappers must restore both origin fields and include them in complete expected-state comparison and same-generation preservation,
including delivery and terminal revisions. Do not recover the old recipient from the current User, destination,
audit record or timestamp. There is no historical hydration, default or backfill contract.

Use exact `(grant ID, stage)` as the per-change intent identity in the consumer's storage scope, not email or time.
At most one call is made per eligible owning attempt. Denied, stale, expired, duplicate/consumed and early CAS-losing
attempts do not stage; a later transaction loss rolls back anything staged. A retry after **known** rollback must
revalidate from current state; a fresh request attempt can allocate a new grant ID. Successive requests for the same
address after terminalization have distinct IDs and reservation revisions. Acknowledgement loss is indeterminate:
reconcile authoritative stored state and consumer intent, do not assume rollback, blindly repeat the business operation
or enqueue afterward based on Events. Post-commit publication failure leaves state, intent and enabled audit committed.
Neither committed intent nor success publication guarantees exactly-once sending. Cancellation/expiry are not participant
stages. Participation does not change Command/Event payloads or delivery-provider boundaries.

## Cancel the exact email-change request (Unreleased)

Use `CancelEmailChange(actorId, userId, emailChangeGrantId)` for both self-service and administrative cancellation.
The canonical payload requires UUID strings `actor_id`, `user_id` and `email_change_grant_id`. Do not substitute
an email address, a delivery ID, or the latest request ID at dispatch or retry time.

Keep the exact delivery ID associated with the request being reviewed (for example, from the committed
`EmailChangeRequested` fact). Resolve it through `FindCredentialDeliveryStatus('email_change', deliveryId)`.
The returned `CredentialDeliveryStatusView` adds the typed `getEmailChangeGrantId()` and serialized
`email_change_grant_id` for that delivery's exact grant, including retained terminal history. For activation
(invitation or self-registration) and password reset, this field is `null`. Direct `fromDelivery()` callers pass
the corresponding ID explicitly for email change and `null` otherwise. There is no raw-grant or secret output.

Authenticate the real caller and admit the status read for the exact request/target before exposing any result.
Use a trusted delivery-to-target binding, not possession of an ID. If resolving a caller-supplied delivery ID
inside a privileged boundary, verify the returned User against the authorized target before returning any data,
without distinguishing foreign from unknown IDs. Independently authorize cancellation for the same target at
entry; the package still checks cross-User administration. After these checks and matching the status View to the
reviewed request, pass the raw Command to Common's `CommandBus::execute()`:

```php
$requestId = $status->getEmailChangeGrantId();
if ($requestId !== null) {
    $commandBus->execute(new CancelEmailChange($actorId, $targetUserId, $requestId));
}
```

Delivery status is not confirmation authority, proof of a current reservation, or a cancellation receipt. The
handler rechecks exact grant ID, issued state and reservation inside its transaction. Stale, foreign or terminal
requests are refused without touching a successor, even at the same destination. Success preserves canonical
email and atomically clears the matching reservation and revokes its grant and recoverable delivery material,
with configured audit. It does not recall sent mail or change unrelated sessions or notification history.

## Optional email-change audit composition (Unreleased)

`RequestEmailChangeHandler`, `CancelEmailChangeHandler`, `DeliverEmailChangeHandler` and `ExpireEmailChangeHandler`
accept optional `auditEvidenceRepository` storage. The request handler takes it before the optional participant.
Omitted/null intentionally disables durable
evidence; a supplied repository must join the User/grant repositories' actual transaction and connection and must
not discard unsupported evidence. Audit storage failure aborts the required outcome transaction.

Requests and cancellations record both self-service and authorized administrative outcomes using their existing
required UserId actor. Cross-User authorization is unchanged. Their current action values are
`user.email_change_requested` and `user.email_change_cancelled`, replacing administrative-only spellings directly.
Request evidence retains an unchanged terminal predecessor when a fresh generation follows prior work.
Delivery preserves the admitted User actor through its subscriber/Command, recording confirmed and committed failed
outcomes, not the temporary claim or provider invocation. Claims and external sends remain separately committed;
rolling back outcome evidence cannot unsend mail or erase the claim. Recovery uses the existing generation/lease rules.

Expiry now uses direct `UserId|AgentId|SystemId|AnonymousId` provenance in Command and Event, with required
`actor_kind` and UUID `actor_id` fields. There is no label reader or fallback identity. Deliberate autonomous cleanup
passes `SystemId::generate()` explicitly; admitted work retains its actual origin. Identity grants no new authority.
The existing actor requirement remains even with audit disabled. `user.email_change_expired` describes only the
committed coupled reservation release and latest issued grant expiry, including inactive Users and material-free
terminal delivery. The admitted occurrence time is retained; early/stale/terminal work creates no evidence, and
CAS loss rolls back both sides. Typed User revisions and exact grant/delivery relationships contain no addresses,
credentials, hashes, ciphertext, entities, provider payloads or diagnostic text. Every record uses the real incoming
message ID and trusted outcome time. Post-commit notification failure still throws and leaves evidence committed;
lost commit acknowledgment remains uncertainty, not proof of rollback or permission to retry blindly.

Consumers update constructors, persisted action mapping and expiry Command/Event/schema handling directly under
ADR 0011 and qualify their actual shared connection, mapping, workers and provider recovery. No backfill, new
scheduler, permission, consumer implementation or release is supplied. Synchronous `confirmEmail` optional auditing
belongs solely to TASK-00127; this slice does not claim that journey complete.

## Ordinary pending invitation status

For the approved [exact invitation HTTP read](../planning/starter-api-and-adapters.md#api-route-decisions),
register `FindPendingInvitationDeliveryStatusHandler` by `queryRegistration()`, with `UserRepository` and
`ActivationGrantRepository`. After admission, fetch `FindPendingInvitationDeliveryStatus` with the exact route
`UserId` (canonical query payload: `user_id`). No audit lookup, second Query, storage write or event is needed.
This is a package Query and result, not a host route or response schema.

The host authenticates the actual caller and checks the exact invitation scope plus current
`MANAGE_INVITATION_DELIVERY`, **or** admits a human Super Admin through the permitted
`MANAGE_USER_INVITATIONS` workflow. Both paths use the same scoped read. Neither grants `READ_USERS` or an
invitation directory under this exact-record endpoint. Refuse unauthorized requests before dispatch; the trusted
bus does not repeat admission. See the [Permission matrix](../planning/permission-matrix.md#human-accounts-sessions-roles-and-audit).

The Query returns `CredentialDeliveryAbsent` for a missing User, a User no longer pending activation, or no
matching current ordinary invitation. It requires the latest issued private-invitation grant, not bootstrap or
self-registration, and the same canonical destination as the pending User. A wrong repository identity or
inconsistent grant/delivery ownership or expiry is an internal fault, not absence. Storage faults propagate.

`InvitationDeliveryStatusView` provides the original User ID, exact latest delivery ID, recorded delivery state
and expiry without addresses, activation links, tokens or provider diagnostics. Delivery states such as delivered,
permanently failed and expired are still visible while the invitation is pending and the grant remains issued.
The read does not perform expiry, claim provider arrival, prove rollback, or authorize recovery. User and grant
reads are advisory, not a locked snapshot; revalidate the exact generation and recovery conditions on each write.

Keep using `FindInvitationDeliveryStatus` for trusted operational inspection, including the local bootstrap CLI
and protected registration recovery. Its broader origin, bootstrap-marker and retained terminal-history behavior
is unchanged. Trusted CLI lookup is not ordinary HTTP authority and does not widen bootstrap-only CLI writes.

## Explicit status and bounded discovery (Unreleased)

`FindInvitationDeliveryStatus` returns `InvitationDeliveryStatusView|CredentialDeliveryAbsent`;
`FindCredentialDeliveryStatus` returns `CredentialDeliveryStatusView|CredentialDeliveryAbsent`. Replace nullable
handling directly: narrow on `CredentialDeliveryAbsent` (serialized `{"state":"absent"}`), otherwise consume the
safe View. There is no nullable compatibility mode. The invitation View additionally requires `ActivationOrigin`
and exposes `getOrigin()` / `origin`; supply the recorded grant origin to `fromWork()` or direct construction.

Invitation reads require the exact requested User; credential reads require the exact purpose/delivery UUID.
Both validate available grant/delivery ownership and expiry correlation. Retained terminal history remains present,
not absent. A contradictory repository result is an internal fault; storage exceptions propagate unchanged.
Absence proves neither rollback nor permission to issue, resend, redeem or disclose another generation. Consumers
still protect every status/worker entry and sanitize errors; Common's opt-in safe HTTP boundary renders internal/
unknown storage faults as generic server errors, not absence or diagnostic-derived not-found outcomes.

Due/expired handlers validate each source's list, element family, admitted time, order, unique User/delivery IDs
and individual maximum before merging. Invitation/reset expired work must retain recoverable delivery status;
email expiry selects issued authority regardless of terminal delivery. Repository adapters still own latest/issued,
material and applicable User-authority eligibility; the safe DTOs cannot prove those facts. No readbacks, locks,
stronger cross-family snapshot or new lifecycle policy are added. Three valid source lists can exceed the final
limit: merge by time instant, delivery ID and purpose, then select global top-N. Due limits remain positive with
no new maximum; expired limits remain 1–100. Empty lists are ordinary success, never a substitute for failure.

All four queries remain read-only and advisory: no claim, expiry, cleanup, admission, transaction, commit, audit
or Events. Commands recheck final authority/state. `CredentialQueryContractTest` and
`CredentialQueryCompositionTest` cover source rejection, terminal history, real Common registration/routing,
serialized Query dispatch, safe-error distinction and unchanged persisted state. Static fixtures prove handler
result unions/list elements and absence narrowing, not generic bus inference (TASK-00128's separate supplier).
Use the [current Common constraint](common-v2.md). TASK-00133's handoff records the earlier Common 1.4.1
qualification, not consumer database/provider qualification.

## Precise Domain type contracts (Unreleased)

Human credential Commands, Queries and Events decode required fields without scalar or object coercion: identity,
actor, email, purpose and timestamp payload fields must be strings, and discovery limits must be integers.
The in-progress [audit contract replacement](audit-evidence.md) additionally requires `actor_kind` alongside
`actor_id` on invitation delivery/resend/retry/expiry and reset delivery/expiry payloads and their affected Events. Direct
UserId/AgentId/SystemId/AnonymousId values preserve the admitted origin; workers do not parse labels or substitute
themselves. Deliberate public registration/reset-request subscribers establish AnonymousId. See the current
[exact cancellation contract](#cancel-the-exact-email-change-request-unreleased) for the required request ID.
[Ordinary invitation issuance](user-lifecycle-contracts.md#ordinary-invitation-composition) requires audit;
the other seven account lifecycle handlers retain optional audit.
Timestamp-bearing payloads require an explicit valid RFC3339 instant, never relative dates or calendar rollover.
Canonical field names, nullability and existing timestamp output precision are unchanged. `fromArray()` remains a
dynamic input boundary; exact `toArray()` shapes describe validated output, not unchecked input assertions.

`DueCredentialDelivery` and `ExpiredCredentialDelivery` expose the union of the three purpose-specific delivery ID
types rather than arbitrary `UniqueId`. Due-work construction validates the purpose/ID pair, nonnegative observed
revision and pending/claimed/retry-pending status. Expired work retains its existing required email-grant ID only
for email change; email authority may need cleanup even after delivery is terminal. Safe status projection rejects
a mismatched purpose/delivery family or negative revision. The OpenAPI due-work status and revision bounds agree.
These DTOs are advisory descriptions, not worker admission, current authority or proof of provider delivery.

Grant transitions now declare `static` results, preserving the actual subtype through immutable replacements and
no-ops. Consumer subclasses overriding these methods must preserve that covariant return contract. Update consumers
that relied on coerced payload fields or fabricated discovery/status values directly; no compatibility mode is
provided. Repositories still return aggregate-or-null and retain complete-state, generation and transaction fences.
No Query absence/failure redesign, generic bus adoption, new recovery policy or consumer qualification is included.

`HumanCredentialPayloadTest` covers every owned message decoder's current round trip and missing/wrong-type fields;
`CredentialWorkIdentityTest` covers purpose/revision/status relationships. Existing grant, worker, repository,
expiry/recovery and generated-schema suites remain preservation evidence. Detailed declaration/member dispositions
and standalone positive/negative static probes belong to the canonical TASK-00116 Work evidence, not public logs.

## Optional password-reset audit composition (Unreleased)

`RequestPasswordResetHandler`, `DeliverPasswordResetHandler` and `ExpirePasswordResetDeliveryHandler` take an optional
last `?AuditEvidenceRepository $auditEvidenceRepository = null`. Move the formerly third request/second delivery audit
argument to the end. Omitted/null deliberately disables durable evidence; configured storage failures abort the staged
outcome. Grant, User and evidence repositories must join the actual owning UoW connection, not independent transactions.

```php
$request = new RequestPasswordResetHandler(
    $userRepository,
    $passwordResetGrantRepository,
    $unitOfWork,
    $passwordResetCredentialGenerator,
    $passwordResetDeliveryCipher,
    $clock,
    $eventDispatcher,
    $auditEvidenceRepository, // Omit or pass null to disable durable audit.
);
$worker = new DeliverPasswordResetHandler(
    $passwordResetGrantRepository,
    $unitOfWork,
    $passwordResetDeliveryCipher,
    $credentialDeliveryProvider,
    $clock,
    $eventDispatcher,
    $userRepository,
    $auditEvidenceRepository,
);
$expiry = new ExpirePasswordResetDeliveryHandler(
    $passwordResetGrantRepository,
    $unitOfWork,
    $eventDispatcher,
    $auditEvidenceRepository,
);
```

The public request deliberately establishes AnonymousId; it has no missing-principal fallback or new actor field.
Unknown/inactive requests retain generic no-work behavior with no evidence. The request's subscriber carries that
same anonymous origin to delivery; other trusted delivery callers supply their original typed actor explicitly.
Existing delivery actor input remains required even when audit is disabled. Autonomous expiry supplies explicit
SystemId; admitted User/Agent origins must not be replaced with a worker label. Expiry Command/Event now require
`actor_kind` plus UUID `actor_id`; update current callers and storage directly, without an old string reader.

Eligible issuance records User plus exact predecessor/cancelled predecessor/successor grant and delivery relationships.
Delivery records only its committed confirmed/retryable/permanent-failure outcome, never its temporary claim. Expiry
records `user.password_reset_delivery.expired` only after a successful exact-state replacement, with actual grant
revisions and EXPIRED delivery status. It removes expired material, not grant authority or a completed password reset.
Occurrence time is the owning request/outcome Clock sample or expiry's trusted admitted `occurredAt`; correlation is
that real incoming message ID. Facts admit only finite status/failure values and typed relationships, not reasons,
credentials, destinations, ciphertext, provider details or raw payloads. Evidence is not public/log response data.

Keep User-before-grant authority validation, latest-generation/claim/lease fences, due time and full CAS unchanged.
Absent/stale/early/terminal/failed-CAS expiry creates no record. Audit failure rolls back staged state/evidence, not an
already committed claim or external send. Recover original work through existing lease/discovery rules. Unknown
commit acknowledgement remains uncertain; post-commit notification failure still throws with evidence durable.
No backfill, generic replay, transport, scheduler, consumer persistence or synchronous password-operation audit is
added. Synchronous change/reset remains TASK-00127. Package modeled-state tests do not qualify real storage/provider
transactions or deployment.

## Optional invitation audit composition (Unreleased)

All four invitation handlers take an optional last `?AuditEvidenceRepository $auditEvidenceRepository = null`.
Update the formerly second repository argument on delivery/resend/retry directly; no compatibility constructor is
provided. Expiry accepts the same final dependency. Omitted or explicit null intentionally provides no durable-audit
guarantee. A configured repository is required persistence, never a best-effort sink. Join the grant repository's
actual UoW connection/transaction, not an independent active transaction.

```php
$worker = new DeliverUserInvitationHandler(
    $activationGrantRepository,
    $unitOfWork,
    $invitationDeliveryCipher,
    $credentialDeliveryProvider,
    $clock,
    $eventDispatcher,
    $auditEvidenceRepository,
);
$expiry = new ExpireInvitationDeliveryHandler(
    $activationGrantRepository,
    $unitOfWork,
    $eventDispatcher,
    $auditEvidenceRepository,
);
```

Existing required originating actors remain required typed inputs even when audit is disabled. Expiry now also
requires `UserId|AgentId|SystemId|AnonymousId`, serialized with both `actor_kind` and UUID `actor_id`; its Event has
the same contract. Autonomous expiry deliberately supplies `SystemId::generate()`, not a worker label or a missing
actor fallback. Authorized User/Agent requests keep that original identity through worker/subscriber execution.
Actor identity, origin, correlation and delivery IDs confer no authorization. Protect alternate workers and buses.

Evidence uses the shared typed User subject and grant/delivery before/after revisions, actual message correlation
and trusted outcome time. Delivery records confirmed or committed classified failure outcomes; resend records the
new generation plus its retained revoked predecessor; retry records the actual retry transition. Expiry records
`user.invitation_delivery.expired` only after a successful expected-state replacement, at the Command's trusted
admitted occurrence time. It does not expire activation authority. No evidence is added for temporary claims,
unknown/stale/terminal/not-due expiry, failed CAS or other no-change branches. Both activation origins remain on
the authoritative grant identified by the evidence and survive resend/retry/delivery/expiry; no origin is inferred
from the transport or event. Evidence captures no recipient, credential, ciphertext or exception diagnostic.

Claims still commit separately, provider calls remain outside transactions, and outcome state plus evidence commit
together. Audit failure rolls back that staged outcome, **not** an already committed claim or external send. Retain
lease/generation/receipt recovery and the stable provider idempotency identity. Lost commit acknowledgement remains
uncertain; reconcile authoritative storage rather than assuming rollback or repeating an effect blindly. Ordinary
post-commit publication failure still throws without erasing committed evidence. This adds no outbox, guaranteed
notification/retry pipeline, rejected-attempt store or Agent issuance-warning behavior. Consumers separately qualify
real storage/connection mapping, all-writer races, restart, provider effects and protected evidence access/retention.

## Composition and persistence

Bind the three purpose-specific cipher capabilities (encryption and decryption), one `CredentialDeliveryProvider`,
Domain grant repositories, audit and User repositories to the package's shared `TransactionalUnitOfWork` connection.
Originating handlers atomically persist grant authority, encrypted delivery and configured required audit before
post-commit publication. Invitation/account optionality is per handler, not a global repository binding.
Do not independently commit one repository or bind participants to different transaction connections.

Persist the complete delivery state: immutable delivery ID, owning User, canonical email, encrypted material, expiry,
explicit due time, status, optional claim token/claimed time/lease, attempt count, last attempt/outcome time and safe
failure classification. Persist the aggregate revision too. Hydration restores exact state; unsupported or corrupt
state must not become new issuance. `EncryptedCredentialMaterial::reveal()` is for approved persistence and cipher
boundaries only, never diagnostics. Material and sensitive invocation objects reject serialization.

Every complete-state `replace()` compares the authoritative predecessor including the revision and every delivery
field. Stale or fabricated predecessors lose without mutation. `add()` and successor writes require pristine delivery
state and fresh generation IDs/digests. Revocation, consumption and other terminal transitions destroy recoverable
material without erasing state needed to reject stale generations.

For the current password-reset persisted authority, mandatory shared User fence, lifecycle cancellation and worker
constructor wiring, follow [recovery composition](operation-outcomes.md#recovery-composition). Delivery remains
separate from redemption authority; consumers qualify their actual all-writer transaction and restart behavior.

## Activation origin (v0.7.0)

`ActivationOrigin` is a required, non-sensitive business fact on `ActivationGrant`, shared by its exact owned
activation delivery generation. Its only serialized values are `private_invitation` and `registration`.
[Bootstrap](super-admin-bootstrap.md#delivery-and-exact-invitation-recovery) uses private invitation delivery with a separate stored recovery marker.
`activation` remains the credential purpose for both; origin is not authorization, template content, historical
User classification or evidence of activation. Reset and email-change work have no activation origin.

Current consumer composition must change directly:

- `ActivationGrant::issue()` and its protected hydration constructor require `ActivationOrigin` as the **first**
  argument. Trusted issuance code chooses it; no delivery, retry, resend or correction Command accepts origin.
  `InvitePendingUserHandler` explicitly issues `PRIVATE_INVITATION`; `RegisterUserHandler` explicitly issues
  `REGISTRATION` in its atomic pending-User/default-Role creation. See [registration composition](user-registration.md).
- Persist the grant's origin with authority, encrypted delivery and audit on the shared transaction connection.
  Hydrate with `ActivationOrigin::from($storedOrigin)` before constructing the grant. Missing/null/unknown values
  reject; do not use `tryFrom() ?? PRIVATE_INVITATION`, historical readers, row conversion or event-based inference.
  The standalone `ActivationDelivery` entity is not an independent issuance record: persist/hydrate its owning
  grant and required origin together, even after delivery material is destroyed.
- Complete-state repository comparisons include origin in **both** the expected predecessor and same-generation
  replacement, including terminal predecessors in `replaceWithSuccessor()`. Same ID/revision with a different
  origin is fabricated state, not a valid transition. Atomic successor creation may establish a new journey only
  through the authorized use case. Keep all existing ownership, digest, revision, claim and latest-generation fences.
- `CredentialDeliveryInvocation` requires a fifth argument, `?ActivationOrigin`: the claimed grant's stored origin
  for activation and explicit `null` for password reset/email change. The constructor rejects a missing activation
  origin or an origin on another purpose. Providers read `getActivationOrigin()` and exhaustively choose their own
  private-invitation versus registration template; they must not select from an event, caller route or `activation`
  purpose alone. No package template, template service or installation-enable switch is supplied. The invocation
  remains short-lived, redacted and non-serializable; delivery ID, not origin, remains the idempotency identity.

Claims, typed outcomes, manual retry, scheduler discovery and lease takeover preserve the generation's stored origin.
A fresh worker reconstructs it from authoritative storage, not the secret-free due/status DTOs. The protected
latest invitation status exposes `activation_delivery_id` and recorded `origin` for administrator inspection;
both are advisory, not recovery or dispatch authority.
Immediate direct dispatch and event-triggered dispatch use that same worker. Both origins are delivered
outside transactions; provider success still does not activate the pending User.

`ResendInvitationDelivery` preserves the latest issued generation's origin in its fresh successor. Ordinary resend
may run after expiry; bootstrap replacement requires recorded permanent failure on the exact, still-unexpired
invitation. `CorrectPendingInvitation` accepts only ordinary private invitations, not bootstrap or registration;
valid correction creates another ordinary private invitation. Administrator restore of a
**deleted** User to pending creates a new private invitation regardless of earlier registration origin. It does not
recover a pending registration; use distinct authorized
[administrator registration recovery](registration-recovery.md) for that pending identity.

Failed writes/commit roll back the coupled changes. A confirmed or uncertain committed claim/outcome is resolved
from persisted state after restart; unacknowledged provider acceptance can still repeat with the same delivery ID.
Post-commit publication failure rethrows without undoing committed work; scheduler recovery does not require that
publication. An already admitted old call can finish externally after replacement, but its stale outcome cannot
mutate the successor, and an obsolete unclaimed command cannot invoke as current work. No exactly-once mail or
reliable-event publication guarantee is introduced. Continue sanitizing storage exceptions at consumer boundaries.

`ActivationOriginTest`, `ActivationOriginRecoveryTest` and the updated issuer/correction/restore tests cover these
package-port outcomes. `ActivationOriginConformance` is a consumer-bindable repository suite: subclass it, supply an
isolated `repository()` and a `restart(repository)` that closes/reopens persistence and hydrates every field without
reissuing grants. Arrange the adapter's real transaction/commit boundary around writes as required by its composition.
The in-memory binding reconstructs grants from current enum values and cloned delivery snapshots; it models restart,
not a real database or process. Bind and extend the failure schedules against the actual shared connection.

Released in [v0.7.0](release-0.7.0.md), this is a **breaking pre-v1 minor** current API/persistence change, not a
v0.6.x patch or an old-data migration route.
The opt-in `Fight.AccessControl.ActivationOrigin` OpenAPI value component describes the enum, not a serializable
provider invocation or a new caller-selected field. Consumers separately qualify real SQL CAS/atomicity, provider
idempotency, keys, actual private/registration template configuration, scheduler restart, public protections and
transport. The [registration journey tests](user-registration.md#package-evidence-map) separately exercise its command,
all default Roles and same-User activation at package ports; neither slice qualifies consumer adoption, release or deployment.

## Explicit claim and outcome transitions

The aggregate `claimDelivery(token, claimedAt, leaseUntil)` and delivery `claim()` require all three arguments.
`confirmDelivery(token, occurredAt)`/`confirm()` require exact claim identity and occurrence time.
`failDelivery(token, occurredAt, failure)`/`fail()` also require a typed failure; permanent failure has its own method.
There is no inferred claim token, timestamp, lease, failure, or epoch-based due-time default. Delivery factories require
an explicit due time. `hasRecoverableMaterial()` is the one shared material predicate.

`ConfirmPasswordResetDelivery` and its handler/schema are removed: consumer transport callbacks cannot bypass the
package-owned committed claim. `PasswordResetDeliveryConfirmed` remains the actual worker's post-commit fact.
All three delivery workers use the same phases:

1. Commit an exact generation claim in a short transaction.
2. Decrypt and call the provider outside every transaction using the immutable generation ID as idempotency identity.
3. Commit one typed delivered/retryable/permanent outcome only while the same claim is live and the complete
   predecessor state still matches. Wrong tokens, outcomes before claim time and outcomes at/after lease expiry reject.

Package worker leases are five minutes, capped at delivery expiry. Retry backoff starts at 60 seconds, doubles with
attempt count and caps at 3600 seconds; a retry at/after expiry terminalizes instead. These are current operational
policies, not historical argument-inference defaults. Delivered, permanent-failure, expired and invalidated state
contains no recoverable material. Unknown provider exceptions become the safe `unexpected_provider` classification,
not persisted vendor diagnostics.

## Registration and recovery

For optional **User self-registration**, use distinct `RegisterUserHandler` with trusted nonempty RoleName defaults and
mandatory creation-time Role fencing, as described in the [registration guide](user-registration.md). Its `UserRegistered`
fact is routed by `InvitationDeliverySubscriber` using fixed `registration` source provenance, not an authenticated actor.
The worker uses stored origin and the normal activation purpose. Registration/default Roles/grant/delivery/audit commit
before any invocation. Pending User and Roles survive publication/provider faults; delivery does not activate the User.
For administrator correction or expired-same-email fresh activation, register `RecoverPendingRegistrationHandler`.
Consumer entries authenticate the caller and check operation permission and exact target before dispatch, for both
registration recovery and private invitation correction. The handlers do not repeat that permission check.
The `PendingRegistrationRecovered` fact is also routed
by `InvitationDeliverySubscriber` after commit, retaining stored registration origin. Follow the
[recovery guide](registration-recovery.md) for mandatory User no-op/correction fencing, expected-generation validation,
rollback and uncertain-commit resolution. The table below lists delivery-worker registrations.

| Message | Handler |
| --- | --- |
| `DeliverUserInvitation` | `DeliverUserInvitationHandler` |
| `DeliverPasswordReset` | `DeliverPasswordResetHandler` |
| `DeliverEmailChange` | `DeliverEmailChangeHandler` |
| `FindDueCredentialDeliveries` | `FindDueCredentialDeliveriesHandler` |
| `FindExpiredCredentialDeliveries` | `FindExpiredCredentialDeliveriesHandler` |
| `ExpireInvitationDelivery` | `ExpireInvitationDeliveryHandler` |
| `ExpirePasswordResetDelivery` | `ExpirePasswordResetDeliveryHandler` |
| `ExpireEmailChange` | `ExpireEmailChangeHandler` |
| `FindCredentialDeliveryStatus` | `FindCredentialDeliveryStatusHandler` |

Optional invitation/password-reset/email-change subscribers provide immediate post-commit dispatch, not guaranteed
recovery. Their complete [Event composition contract](#human-delivery-event-composition) records all eight static mappings,
accepted local payload annotations, optional restoration, metadata separation and actual dispatcher failure semantics.
Schedule `FindDueCredentialDeliveries` with current time and a positive bound. Dispatch the returned purpose,
User ID and delivery ID through the matching direct command using the consumer's trusted audit identity. Never derive
credentials or destinations from scheduler data. Authoritative latest generations only are returned, ordered by
eligibility time then delivery ID: pending/due retries at due time and abandoned claims at lease expiry.

With synchronous dispatch, wait for the page's attempts to finish before rediscovery. With asynchronous queues,
enqueue at most one bounded page per cycle; do not loop on still-due rows before claims can commit. Concurrent workers
may discover the same row; only a committed claim winner invokes the provider. Infrastructure schedules package
messages, not another claim/backoff/outcome state machine.

A provider acceptance followed by lost outcome commit may repeat invocation with the same delivery ID. This is
at-least-once invocation, not exactly-once effect. The provider adapter must make repeated identities converge and
return `DELIVERED`, `RETRYABLE_FAILURE` or `PERMANENT_FAILURE`. Replacement generations have fresh identities.
Secret-free status queries do not expose claim tokens, credentials, hashes, ciphertext or provider errors.

For registration and private invitation alike, `DeliverUserInvitationHandler` attempts `CommandFailedEvent` with the
original safe delivery command and constant `User invitation delivery failed.` text, not arbitrary storage/subscriber
diagnostics. Failure notification is best effort: even if it throws, the same original operation throwable reaches the
caller. Confirmed registration/claim/outcome commits are not undone by later publication failure. Consumers must still
sanitize rethrown faults and secure event/log access. The current [operation-outcome contract](operation-outcomes.md)
also applies to reset/email-change workers, their request handlers and manual invitation retry.

## Human delivery Event composition

Register these subscribers with Common's synchronous `SimpleEventDispatcher` and configure the three delivery
Commands on the consumer's supported `CommandBus`. Each subscriber retains its configured bus and static
`eventRegistration()`. Its public callback accepts `EventMessage`, extracts the matching fact with an accurate
local payload `@var`, and returns void after `execute()` or the documented no-delivery return. Common's
`EventMessage::payload()` remains statically `Payload`; registration strings do not give generic Event inference.

### Complete route and member dispositions

| Subscriber / method | Registered fact | Dispatched Command / actor |
| --- | --- | --- |
| `InvitationDeliverySubscriber::onInvitationDeliveryResent` | `InvitationDeliveryResent` | `DeliverUserInvitation` / original typed actor |
| `::onInvitationDeliveryRetryRequested` | `InvitationDeliveryRetryRequested` | `DeliverUserInvitation` / original typed actor |
| `::onPendingRegistrationRecovered` | `PendingRegistrationRecovered` | `DeliverUserInvitation` / original `UserId` |
| `::onUserInvited` | `UserInvited` | `DeliverUserInvitation` / original typed actor |
| `::onUserRegistered` | `UserRegistered` | `DeliverUserInvitation` / canonical `AnonymousId` |
| `::onUserRestored` | `UserRestored` | `DeliverUserInvitation` / original `UserId`, only with a delivery ID |
| `PasswordResetDeliverySubscriber::onPasswordResetRequested` | `PasswordResetRequested` | `DeliverPasswordReset` / canonical `AnonymousId` |
| `EmailChangeDeliverySubscriber::onEmailChangeRequested` | `EmailChangeRequested` | `DeliverEmailChange` / original `UserId` |

Each Command carries the exact User ID and purpose-specific delivery-generation ID from the fact. Recovery uses
only the successor generation. Restoration without a delivery ID schedules nothing; User state cannot supply a
missing generation. `CorrectPendingInvitation` has no immediate subscriber route; use durable discovery.
Actor provenance grants no authority and never falls back to ambient identity. The shared
`Timing/Service/Clock::now(): DateTimeImmutable` supplies trusted time at invocation, not a monotonic clock or
transaction deadline. Consumers own their sampling, admission, lease and deadline rules.

### Composition and failure bounds

The bus creates a new Command message ID and timestamp with empty metadata. The Event's envelope trace, time
and metadata are not implicitly carried forward; business actor and generation fields are explicit payloads.
Consumers that need transport correlation own that composition and must not treat metadata as authority.

A fact is neither a grant nor a delivery receipt. Issuance commits before publication. The actual dispatcher
reports missing Command handlers or worker failures as `EventDispatchFailed`, retaining the original handler
throwable, possibly within another dispatch aggregate. Do not assume direct outer throwable identity, rollback of
issuance, automatic replay or exactly-once delivery. Failure reporting cannot replace the primary fault. Provider
invocation remains outside transactions; use the worker contracts for claims, outcomes and retries.

`DeliverySubscriberCompositionTest` covers all eight decoded Event routes with real Common routing, exact Command
arrays, no-delivery, envelope separation, unrelated routes, missing handler configuration and retained worker
failure without replay. `DeliveryFailureCompositionTest` covers real reset/email-change claim, outcome and
publication faults, double-notification failure, persistence/audit, provider ordering and discoverable recovery.
These are package composition checks, not qualification of a consumer's SQL, workers, provider or queue.
See [type fixtures](type-contracts.md) and TASK-00136's Work handoff for exact evidence and dependency lanes.

## Manual invitation retry admission (v0.6.0)

For ordinary invitations, `RetryInvitationDelivery(actorId, userId)` targets the latest generation at execution.
Bootstrap invitations instead [require the exact delivery ID](super-admin-bootstrap.md#delivery-and-exact-invitation-recovery).
Protect the entry point with consumer authorization; actor provenance does not grant permission.
`RetryInvitationDeliveryHandler` requires these constructor arguments, in order:

1. `ActivationGrantRepository`
2. `AuditEvidenceRepository`
3. `TransactionalUnitOfWork`
4. `Fight\AccessControl\Application\AccessControl\Timing\Service\Clock`
5. Common `EventDispatcher`

Update consumer DI/factories directly. There is no optional/system-clock fallback or historical constructor. This is
a **breaking pre-v1 minor** composition change selected for [v0.6.0](release-0.6.0.md), not a drop-in v0.5.x patch.
Version selection and this guide do not establish publication.
For that v0.6.0 retry repair, Command/event payloads, repository signatures, persisted state and provider idempotency
formats were unchanged. The v0.7.0 activation-origin contract above separately changes issuance/hydration and
provider composition plus required persisted state.

Inside the shared transaction, the handler reads the latest grant, then takes one fresh clock sample before mutation,
complete-state CAS and audit. Only still-issued authority with `now < expiresAt` and material-bearing `RETRY_PENDING`
delivery may retry. Exact expiry, including fractional/timezone-equivalent equality, rejects. Missing, consumed,
revoked or ineligible delivery also rejects with Common Application `StateConflict` and constant text
`The activation delivery work is no longer retryable.` A lost CAS retains the same class and constant concurrent-change
message. Map the exception class, not parsed text. Current `CommandFailedEvent` evidence retains the safe command
with constant `Invitation delivery retry failed.` text; notification failure cannot mask the original throwable.
This notification policy supersedes the historical v0.6.0 diagnostic policy, not its retry admission behavior.
Sanitize rethrown faults and event/log boundaries separately in the consumer.

Rejected expiry performs no retry transition, replace, revision/due/history/material change, retry audit, retry-request
fact, decryption or provider invocation. It does **not** clean up the old row or implicitly resend. A successful retry
keeps grant/User/digest/expiry, destination, material, delivery ID and attempt/outcome/failure history. Only the existing
retry transition, due-time reset to the previous attempt and one revision advance occur. Grant and retry audit commit
together, then `InvitationDeliveryRetryRequested` can invoke the optional subscriber. Publication failure cannot roll
back that confirmed commit and is not converted into a success/warning result.

This is **admission-time**, not wall-clock-at-commit or completion-before-expiry enforcement. A transactional wait/read
that crosses expiry rejects using the fresh post-read sample. A sample before expiry may be followed by expiry before
commit or subscriber claim: the existing worker independently rejects expired claims, while the committed retry
state/audit survives. Scheduler recovery, committed claims, backoff, leases and at-least-once provider invocation remain
unchanged. Manual retry admission differs from a worker retryable outcome whose next backoff reaches expiry (which
terminalizes delivery), and from the separate expiry-cleanup commands below.

For expired but still-issued authority, explicit authorized `ResendInvitationDelivery` revokes the predecessor and
creates a fresh credential/grant/delivery ID and expiry. It is fresh authority, not a retry or TTL extension; consumed
and revoked authority remain ineligible for resend. A new retry command can target an eligible latest successor, but
stale predecessor CAS/worker references cannot revive the obsolete generation.

## Offline expiry cleanup (v0.5.0)

Due discovery deliberately excludes exact/post-expiry work. Schedule the separate
[expired-work query and direct cleanup commands](credential-expiry.md) before the unchanged due-work path.
Invitation/reset expire recoverable delivery; email expires issued authority and its exact bound User reservation,
including finished delivery and inactive/restored accounts. Expiry needs no keys, decryption or providers. The three
repositories require bounded `findExpired()` and email grants persist the explicit reservation-revision binding supplied
by `RequestEmailChangeHandler`. Read the guide for atomicity, no-progress scheduling, restart and real-consumer obligations.

## Verification and limits

`ActivationDeliveryLifecycleTest`, the three grant suites and `CredentialDeliveryTransitionTest` prove explicit
claim fencing, stale/wrong/expired outcomes, retry/expiry and material destruction. The three delivery-handler suites
exercise actual package provider calls outside transactions, failed outcome commits and restart. Repository and
query-handler tests exercise modeled complete-state CAS and bounded due/status reads. `CredentialDeliveryComponentsTest`
checks generated schemas against runtime payloads in the default gate.

`RetryInvitationDeliveryHandlerTest` adds the saved regression, boundary/subscriber matrix, fractional equality,
post-read clock timing, same-identity/history, eligibility, deterministic writer schedules, persisted rollback and
post-commit-failure cases. `DeliverUserInvitationHandlerTest` retains lost-outcome-commit/repeated-delivery-ID proof;
these controlled package tests do not establish real PostgreSQL or provider deduplication conformance.

Run focused checks and `./bin/build`; consumer qualification separately requires actual database transactions,
concurrent writers, key handling, provider deduplication and scheduling. No migration, data reset, release, consumer
adoption or deployment is established by package verification.
