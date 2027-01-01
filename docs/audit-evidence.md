# Typed audit evidence

TASK-00122 replaces the pre-v1 evidence and persisted contract directly across existing writers and their
current callers, fixtures and schemas. The TASK and canonical Work handoff own package verification evidence.
TASK-00123 adds optional composition for the eight User account lifecycle handlers described below; TASK-00124
adds [optional invitation delivery/expiry composition](credential-delivery.md#optional-invitation-audit-composition-unreleased).
TASK-00125 adds [optional reset request/delivery/expiry composition](credential-delivery.md#optional-password-reset-audit-composition-unreleased).
TASK-00126 adds [optional email-change composition](credential-delivery.md#optional-email-change-audit-composition-unreleased)
for request/cancel/delivery/expiry, including self-service outcomes.
TASK-00127 adds [optional synchronous User/session composition](user-authentication.md#optional-atomic-audit).
TASK-00168 demonstrates [Role lifecycle audit composition](role-revisions.md#optional-lifecycle-audit-unreleased),
using TASK-00153's implemented optional lifecycle writers.
TASK-00154 adds [optional custom Role Permission grant/revoke composition](role-membership-contracts.md#optional-role-permission-audit-composition).
TASK-00155 adds [optional User Role membership composition](role-membership-contracts.md#optional-user-membership-audit-composition).
TASK-00156 adds [optional Agent name-change composition](agent-name-updates.md#optional-atomic-name-change-audit-unreleased).
For version and publication status, see the [changelog](../CHANGELOG.md). This guide does not establish consumer qualification.

## Current construction and persistence

`AuditEvidence::record()` requires a direct `UserId|AgentId|SystemId|AnonymousId`, `AuditSubject`, `AuditAction`,
trusted outcome `DateTimeImmutable`, admitted facts and explicit nullable `AuditCorrelation`. It generates a
non-nil `AuditEvidenceId`. `fromArray()` restores that identity rather than generating another record.
There are no actor-string factories, old-shape readers or arbitrary context fields.

Persist exactly `id`, `actor`, `subject`, `action`, `occurred_at`, `correlation` and `facts`. Actor and subject
representations contain both `kind` and `id`; equal UUID text never erases kind. `AuditActorKind` is only the
finite discriminator codec, not an actor wrapper, principal resolver or authorization service. A caller label
is not necessarily a UUID. Commands carrying typed provenance serialize `actor_kind` alongside `actor_id`;
missing kinds and labels reject rather than selecting a fallback actor.

Time preserves microseconds and offset in `Y-m-d\TH:i:s.uP` form. Writers supply their actual outcome clock sample,
not envelope creation or insertion time. Correlation holds the incoming `MessageId` and/or complete retained
`AgentOperationKey`, including namespace/caller scope. Synchronous paths without either use null. Never invent
correlation; record identity/correlation is neither authority nor universal deduplication.

## Fixed actor identities

`SystemId` and `AnonymousId` are direct Fight Common `UniqueId` values in
`Fight\AccessControl\Domain\AccessControl\Audit`. They need no account, registry, singleton or actor wrapper.
Both `generate()` and `fromString(Uuid::NIL)` create typed values containing the same canonical nil UUID
(`00000000-0000-0000-0000-000000000000`), not random IDs. `fromString()` rejects every other spelling or value,
including whitespace, braces and URNs, with Common's Domain `DomainException`.

Persist the actor kind separately and reconstruct with the known concrete type's `fromString($id->toString())`.
String casts and JSON contain only the nil text. Equality and hashing distinguish concrete kinds even when
UUID text matches; do not assume cross-kind ordering. Native PHP object deserialization and reflection are
not supported hydration paths. Neither identity can substitute for the unique non-nil evidence ID, a message
ID or a deduplication key.

Use `SystemId` for deliberate autonomous work and `AnonymousId` for a deliberately unauthenticated origin.
Keep an admitted `UserId` or `AgentId` when a worker continues that caller's work. Missing actor data is not
permission to choose either fixed identity. Attribution grants no authority and package value tests do not
qualify consumer storage or provenance authentication.

## Admitted facts

- `AuditUserOutcome` captures actual before/after `AuditUserRevisions` and applicable typed grant relationships.
  These snapshots contain lifecycle and authoritative counters, not email addresses, hashes or entities.
  Creation has no predecessor and retains initial counters (including the actual default-Role assignments for
  registration). Each supported action validates its lifecycle transition, exact one-step affected counters and
  unchanged unaffected counters. Same-address pending-registration recovery may leave User counters unchanged;
  enable/restore do not invent security-counter increments. Soft deletion retains an actual successor, not
  fictitious physical removal.
- `AuditUserRoleOutcome` captures actual before/after User counters, advancing only authorization-assignment once
  while preserving lifecycle/authentication and other counters. It includes a typed related Role ID and the complete
  `role_reference_revision` read for admission, not a Role mutation or a new caller precondition. Existing membership
  reference fences do not promise an unchanged Role definition through commit. Both membership actions preserve this
  distinction; no generic User revision is invented and no raw data/context bag is admitted.
- `AuditGrantOutcome` captures actual grant revisions/delivery identities without implying a User mutation.
  Delivery facts carry the actual persisted `CredentialDeliveryStatus` and bounded failure classification, not provider
  diagnostics. `permanent_provider` pairs only with `permanent_failure`. `retryable_provider` and
  `unexpected_provider` pair with `retry_pending` when the next retry is strictly before expiry, or `expired`
  when the next retry would fall at or after expiry. An `expired` delivery-failed record requires the retryable
  attempt classification; it is not a separate expiry-cleanup action. Invitation and password-reset delivery expiry
  actions record `expired` without an attempt classification; email-change expiry still records the separate
  grant and reservation outcome. Each grant reference retains its family; a replacement can identify different
  predecessor and successor grants/deliveries without fabricating an increment across their identities. User and grant outcomes
  additionally retain `replaced_predecessor`: the old generation's actual post-cancellation revision, or its
  unchanged terminal revision when appending after terminal history. It is required when replacing a different
  grant identity and absent on initial issuance/in-place outcomes. The original, retained predecessor and new
  successor are separate facts, not a fictional before/after revision of one grant. An in-place outcome preserves
  its delivery identity and advances the grant revision exactly once without overflow. New-generation issuance
  starts at revision zero with a distinct delivery; delivery confirmation/failure and retry cannot replace a
  generation. Initial issuance also starts at zero when there is no predecessor. Consumption/cancellation requires
  both operands of the same exact generation, never a fresh or replaced grant. Dangling grant predecessors reject.

  | Existing action | Admitted grant relationship |
  | --- | --- |
  | Invite/register User | Initial activation issuance, no grant predecessor |
  | Correct invitation/recover registration | Replacement activation issuance; retained predecessor advances once by cancellation |
  | Restore User | Initial activation issuance only for pending activation; active restoration has no grant facts |
  | Enable/disable/delete User; change password | No grant facts (incidental lifecycle cancellation is not this outcome's relationship) |
  | Complete password reset | Exact reset generation consumed, advancing once |
  | Request email change | Initial email-change issuance or replacement retaining the unchanged terminal predecessor |
  | Cancel/confirm/expire email change | Exact email-change generation cancelled/consumed/expired, advancing once; expiry preserves any existing User lifecycle state |
  | Resend invitation | Replacement activation issuance; retained predecessor advances once by cancellation |
  | Request password reset | Initial reset issuance or replacement retaining the cancelled/unchanged terminal predecessor |
  | Delivery confirmation/failure; invitation retry | Exact grant/delivery generation, advancing once; no replacement |
  | Invitation/password-reset delivery expiry | Exact family grant/delivery generation, advancing once with EXPIRED delivery; no User/recovery-authority mutation |

- `AuditAgentOutcome` captures credential identities/revisions/lifecycle and the actual issuance delivery ID.
  Its current persisted shape also requires nullable `operation_revision`: issuance records the actual newly inserted
  operation revision; revocation does not invent one. Both issuers now support
  [optional atomic audit and retained typed origin](agent-provisioning-operations.md#optional-atomic-issuance-audit-unreleased).
  Provisioning has no predecessor and starts ACTIVE at credential revision zero; rotation advances exactly once
  from an ACTIVE predecessor to a distinct ACTIVE credential. Revocation retains the same credential identity and
  revision while changing ACTIVE to REVOKED. Noncreation outcomes retain arbitrary authoritative existing revisions,
  including terminal revision limits where no increment is needed. Issuance requires its real scoped operation correlation.
- `AuditAgentDeliveryOutcome` retains typed credential/delivery relationships, original credential revision and
  actual before/after operation revisions/dispositions, with a closed optional failure classification. Four actions
  distinguish confirmation, committed failure, expiry and exhausted attempts. Full original scoped-key correlation
  is required. The delivery owner supplies retained origin and exact transition time inside the real outcome
  transaction; internal claims/admissions/polls add none. No receipt, material or diagnostic payload is admitted.
  See [optional delivery composition](agent-credential-delivery.md#optional-atomic-delivery-audit-unreleased).
- `AuditAgentNameOutcome` admits only `{name_changed: true}` for `agent.name_changed`, with a typed Agent subject
  and the existing required UserId/AgentId origin. The owning handler supplies exact persisted changedAt and actual
  message correlation. No name text, credential snapshot, synthetic name revision or assignment revision is captured.
- `AuditAuthenticationOutcome` combines bounded User revisions with actual session identity and creation/rotation
  revisions. Activation additionally retains the exact consumed grant/delivery generation. Login and rotation do not
  invent grant changes; refresh preserves User counters. Issuance has no session predecessor and starts at zero;
  rotation advances exactly once. Actions distinguish activation, login and successful refresh; none claims token receipt.
- `AuditSessionRevocation` retains the session identity and actual before/after revisions. Only
  `refresh_session.administratively_revoked` requires a `reason` field: the exact trimmed 1–500 character
  explanation. The current reader rejects administrative evidence without it. Self-service revocation, logout
  and terminal replay omit the field. Administrators must not enter secrets; the package does not scan or redact
  the explanation.
- `AuditRoleRevisions` preserves the complete incarnation/sequence with explicit absent creation/removal state.
  Creation requires sequence one of the supplied incarnation, without generating or replacing it. Changes retain
  that incarnation and advance exactly once; removal retains any authoritative predecessor and no successor.
  `AuditRolePermissionOutcome` additionally admits the related `PermissionId` for grant/revoke actions.
- `AuditFeatureOutcome` retains actual positive before/after revisions, availability status and related testing
  Permission; creation requires OFF at revision one, and creation/removal explicitly omit nonexistent state.
  Status and Permission changes are distinct actions.
- `AuditPermissionOutcome` admits canonical name, tier and managed ownership before/after an actual definition change,
  with explicit absent creation/removal state. Reconciliation retains managed ownership in both states; it cannot
  claim a custom Permission or demote managed ownership. Permissions have no package revision: none is fabricated.

`AuditAgentPermissionOutcome` retains actual before/after assignment revisions and disjoint typed granted/revoked
Permission lists. `AuditManagedRoleOutcome` retains complete Role incarnation/revisions and nullable before/after
Permission memberships. `AuditAgentMaintenanceOutcome` retains original credential/delivery relationships, actual
operation revisions, bounded wrapping labels and closed failure classification. These shapes do not capture
credential envelopes, policy snapshots, authority epochs or diagnostics.

All current family owners explicitly insert their supported facts inside their actual mutation transactions when
storage is supplied. Helpers, planners and schedulers do not independently record those outcomes.

`AuditSubject` admits only the supported User, Agent, Role, Permission and Feature identities. Action/facts must
also support that subject; accepting an identity alone does not add a new outcome or audit-writing path.
Family-owned admission and executable writer proof remain distinct from shared value construction/hydration.

Facts do not accept credential, token, hash, ciphertext, raw message/entity, exception or arbitrary context
fields. Administrative session revocation is the only fact that accepts a free-text explanation. Evidence and its
identifiers are not automatically authorized public response/log data.

## Provenance versus authority

Existing business authorization remains mandatory and independent. Administrative User IDs retain their policy
checks. Registration and reset-request paths deliberately establish `AnonymousId`; this is declared public-entry
semantics, never missing-data recovery. Password reset completion and email confirmation now accept explicit
nullable typed provenance; with audit enabled, missing provenance rejects generically after credential admission
and before the first mutation. The same applies to activation, logout and terminal replay. Disabled calls and pure
no-change paths gain no new audit-only actor obligation. Login/current-credential rotation use the verified User;
password change and session management retain their admitted actor. The target User ID alone does not prove an
authenticated actor.

`AgentOperationAuthorization` authenticates the real invoker and fences current caller/delegation/target/destination
policy, then returns explicitly established nullable typed **originating** provenance. Null is explicit absence,
not a fallback; a new enabled mutation rejects it before mutation, while original-key resolution needs no new
audit-only actor. A delegated worker stays itself for
authorization and preserves the originating User/Agent for audit. Do not parse the scoped caller label, rewrite the
scope or use a supplied audit identity as an authorization grant. Consumer implementations must update this breaking
port contract; no actual adapter or shared-connection qualification follows from package fixtures.

`AgentCredentialLifecycleFailed` now preserves typed provenance as `actor_kind` plus `actor_id`. Both are explicitly
null when no origin has been admitted; this coarse failure notification is not committed mutation evidence and
cannot fabricate an actor. The synchronous revocation owner preserves its supplied typed actor even on failure.

## Atomicity and explicit optionality

Keep `AuditEvidenceRepository::add()` inside the existing owning mutation transaction on the same connection.
Configured audit failure aborts staged work; it never means auditing is disabled. Concurrent losers roll back their
evidence. Uncertain commit is not rollback proof. Retained-key resolution adds no duplicate evidence and cannot
backfill history. External delivery effects, separately committed claims and ordinary post-commit propagation retain
their own truthful outcomes. Agent provision/rotation alone retain their existing confirmed-commit publication policy;
void Commands do not return or reconstruct publication warnings.

For owners with **optional audit**, omitting the nullable repository or passing `null` intentionally disables audit;
no enable flag or no-op repository is required. [Ordinary invitation](user-lifecycle-contracts.md#ordinary-invitation-composition)
requires audit and records the baseline assignment in the same initial User outcome. In `RequestEmailChangeHandler` and
`EmailChangeConfirmation`, `?AuditEvidenceRepository $auditEvidenceRepository = null` comes immediately before the
final `?EmailChangeTransitionParticipant $emailChangeTransitionParticipant = null` argument. The two dependencies are
independent: to configure participation without audit, pass `null` in the audit slot or use the named
`emailChangeTransitionParticipant` argument. See the
[atomic email-change participation contract](credential-delivery.md#atomic-email-change-notification-intent-unreleased).

Enabled evidence needs provenance before its first required mutation, while pure no-change/disabled execution
gains no new audit-only actor obligation. TASK-00122 defines optional audit; TICKET-00044 through TICKET-00047 own
optional constructor wiring, family admission and expanded outcomes. TASK-00123 implemented this composition for
InvitePendingUser, RegisterUser, CorrectPendingInvitation, RecoverPendingRegistration, EnableUser, DisableUser,
DeleteUser and RestoreUser. Except for `InvitePendingUser`, which now requires audit, their final
`?AuditEvidenceRepository $auditEvidenceRepository = null` argument may be omitted or explicitly null; no evidence
or evidence identity is constructed in that composition. All existing business-required actors remain required;
public registration deliberately establishes AnonymousId only for enabled evidence. No new audit-only actor input
is needed in this slice because its existing typed Commands already supply sufficient provenance. Target admission,
Role/reference fences and coupled persistence do not depend on enabling audit. TASK-00127 introduced audit as the
final nullable dependency for all four synchronous owners and RevokeSessionHandler, including previously mandatory
password/email paths. TASK-00185 later added the participant after audit in `EmailChangeConfirmation` and
`RequestEmailChangeHandler`. Meaningful activation/login/rotation/logout/password/email and self/admin revocation
outcomes are covered. Benign refresh conflicts, rejected work and concurrent helper no-change have no new mutation record;
terminal replay's actually committed revocation is recorded before outward refusal. Helpers never add evidence.
All remaining covered Role, membership, Agent administration/credential/delivery/maintenance and Feature/policy
owners also take audit as a final nullable dependency. Binding one writer never enables another implicitly.

### Qualify the audit transaction

Bind [transaction conformance](../tests/Application/AccessControl/Audit/Conformance/AuditTransactionConformance.php)
and [storage conformance](../tests/Application/AccessControl/Audit/Conformance/AuditStorageConformance.php) from
the same revision's development test tree to the real writer, repositories and UoW. Keep test fixtures out of
production autoload. Verify the underlying connection/transaction identities, whole rollback after faults on
both sides of the audit write, fail-closed unsupported hydration and independent reopen/readback of exact facts.
Use the actual SQL adapter and process boundary for claims about SQL or restart. Package fixtures do not qualify
those boundaries or every family's optional composition.
Consumers still own persistence,
access/retention, schema/deployment and actual connection/race/restore qualification; no backfill is provided.
