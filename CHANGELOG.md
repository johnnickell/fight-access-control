# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- [Exact pending invitation delivery status](docs/credential-delivery.md#ordinary-pending-invitation-status)
  for an admitted starter request, using `FindPendingInvitationDeliveryStatus`. The existing broader operational
  Query, its View and trusted CLI/registration uses are unchanged.

## [0.14.0] - 2027-01-01

Prepared on this date (UTC); see the [release overview](docs/release-0.14.0.md).

### Breaking changes

- [Ordinary invitation composition](docs/user-lifecycle-contracts.md#ordinary-invitation-composition) now requires
  `AuditEvidenceRepository`, `ManagedPolicy`, and `RoleRepository` in `InvitePendingUserHandler`. The invitation
  commits only the configured managed `ROLE_USER` assignment with the pending User, activation grant, queued
  delivery and audit. `USER_INVITED` evidence now requires initial assignment revision `1`; previous revision-`0`
  evidence is outside the current contract. Command and Event payloads are unchanged.
- [First Super Admin bootstrap eligibility](docs/super-admin-bootstrap.md#hold-one-authoritative-transaction)
  must use the authoritative User store under the installation guard. Any existing User blocks bootstrap,
  not just a Super Admin. An empty store does not override a permanent record, pending bootstrap, restore
  block, or unknown installation state. This is an adapter contract change, not a new eligibility enum or payload.

## [0.13.0] - 2026-12-20

Prepared on this date (UTC); see the [release overview](docs/release-0.13.0.md).

### Breaking changes

- Require Fight Common `^2.0.0`. The six paged Queries now inherit Common's stricter input validation:
  use positive page and size values, a representable offset, and `ASC` or `DESC` directions. Use `null`, not
  zero, for Common's defaults. Valid request and result shapes are unchanged. See the
  [Common 2 integration notes](docs/common-v2.md) for the package and host responsibilities.
- Five PHP classes now keep their state private. Direct property access breaks when upgrading to this version.
  Replace reads (and the PSR-15 state write, if used) as follows. Constructors, canonical payloads and stored fields
  are unchanged.

  | Class | Old property → replacement |
  | --- | --- |
  | [`PermissionDeclaration`](docs/http-permission-admission.md#inward-contract-and-trusted-composition) | `mode` → `getMode()`; `requirements` → `getRequirements()` |
  | [`EmailChangeTransition`](docs/credential-delivery.md#atomic-email-change-notification-intent-unreleased) | `stage` → `getStage()`; `userId` → `getUserId()`; `grantId` → `getGrantId()`; `reservationRevision` → `getReservationRevision()`; `origin` → `getOrigin()`; `occurredAt` → `getOccurredAt()`; `confirmationActorId` → `getConfirmationActorId()` |
  | [`EmailChangeRequestOrigin`](docs/credential-delivery.md#atomic-email-change-notification-intent-unreleased) | `requesterId` → `getRequesterId()`; `oldMailbox` → `getOldMailbox()` |
  | [`NativeDiagnostic`](docs/codeigniter-permission-admission.md) | `nativeMessage` → `getNativeMessage()`; `nativeContext` → `getNativeContext()` |
  | `RequestAuthenticationState` (PSR-15 chain state) | `context` → `getContext()`; replace non-null assignments with `establishContext($context)` and leave the existing context alone on a null gate result |

  Known consumers are the CodeIgniter starter's password filter (declaration mode and requirements) and Fight Agent OS's
  email-change origin persistence (requester ID and old mailbox reads in record mapping and expected-state comparisons).
  Update callers and the AccessControl dependency together when each consumer is ready. Existing pins keep working;
  no data migration is needed for this change.

- Activation-grant storage adapters must persist and hydrate the bootstrap marker, include it in complete-state
  comparisons, and preserve it on replacement. For bootstrap resends, check expiry with fresh authoritative time
  under the per-User write fence, after any wait; if expired or time cannot be verified, write neither generation.
  See the [bootstrap storage and recovery contract](docs/super-admin-bootstrap.md).

### Added

- `BootstrapSuperAdmin` prepares the first pending Super Admin in one transaction, with both Role memberships,
  an activation grant, and a permanent record that closes bootstrap. The host supplies a trusted local CLI and
  storage; delivery follows commit. Bootstrap retries and resends require the exact delivery ID, and address
  correction is refused. Ordinary invitation callers may still omit the delivery ID.

### Fixed

- The generated `ListActiveSessions` OpenAPI component now declares a minimum of `1` for `page` and `per_page`,
  matching Common 2 validation.

## [0.12.0] - 2026-12-11

Prepared on this date (UTC); see the [release overview](docs/release-0.12.0.md).

### Breaking changes

- `PasswordManagement::changePassword()` now throws `CurrentPasswordMismatch` instead of `AuthenticationRequired`
  for a wrong current password when the expected User authority is still current. Hosts can map just that type to a
  [field error without signing the User out](docs/user-authentication.md#wrong-current-password-after-session-admission).
  Missing, ineligible or lost authority still throws `AuthenticationRequired`.
- `GrantPermissionToCustomRole` and `RevokePermissionFromCustomRole` now require `RoleRevision $expectedRevision`
  as their fourth constructor argument and the canonical `expected_revision` string in serialized input and OpenAPI.
  Stale revisions fail with `PreconditionFailed` even for an apparent no-op. Handler constructors and success Event
  shapes are unchanged. See [Role caller revisions](docs/role-revisions.md) for exact synchronous response guidance.
- `ReconcileManagedPolicyHandler` now requires a host `ManagedPolicyUnitOfWork` instead of a generic
  transaction port. Overlapping full applies must run in sequence with fresh reads or roll back as a conflict.
  See [managed-policy composition](docs/operation-outcomes.md#managed-policy-composition).
- Host refresh-session adapters must enforce digest uniqueness across sessions' current credentials and retained
  history in the atomic insert and rotation writes. See [User and session storage types](docs/user-authentication.md#user-and-session-wire-and-storage-types).

### Fixed

- Overlapping refreshes can return a token-free conflict without revoking the winning session. A rejected
  rotation against unchanged authoritative state gets one fresh replacement attempt before `StateConflict`.
- Permission admission distinguishes provider faults from genuine denials and rejects inconsistent protected
  Permission sources. Symfony clears stale authentication context on dispatch failures; CodeIgniter workers
  have an explicit request cleanup hook. Feature pages batch testing Permission reads and reject inconsistent results.
- Credential transitions check deadlines against authoritative state. Human delivery workers recheck the claim
  before sending and match the complete grant before recording the outcome. Agent delivery enforces authorization
  and retention deadlines before claim; elapsed-time scheduling remains consistent across clock changes.
- Email-change expiry treats concurrent cancellation as a no-op and reports write contention as `StateConflict`.
  Activation and registration recovery use the same write order. Already-matching managed Permissions keep
  their timestamps and add no per-Permission audit record. Token lifetimes no longer change through shared intervals.

## [0.11.1] - 2026-11-28

See the [release overview](docs/release-0.11.1.md).

### Fixed

- `TokenSet` now refuses native PHP serialization and redacts both credentials in ordinary PHP debug output.
  Explicit getters and the browser and portable response contracts are unchanged.

## [0.11.0] - 2026-11-20

Prepared on this date (UTC); see the [release overview](docs/release-0.11.0.md).

### Breaking changes

- Administrative session revocation audit evidence now retains the exact trimmed explanation in `facts.reason`.
  Readback requires the field for `refresh_session.administratively_revoked`; other revocation audit records and
  success events are unchanged. See [typed audit evidence](docs/audit-evidence.md#admitted-facts).

## [0.10.1] - 2026-11-19

Prepared on this date; see the [release overview](docs/release-0.10.1.md).

### Fixed

- Invitation, password-reset and email-change deliveries now commit expiry and one delivery-failed audit entry
  together when audit is enabled and a retryable failure would schedule the next attempt at or after expiry.
  The entry retains the bounded failure classification, not provider diagnostics. Retry timing and worker
  admission are unchanged. See [typed audit evidence](docs/audit-evidence.md).

## [0.10.0] - 2026-11-18

Prepared on this date; see the [release overview](docs/release-0.10.0.md).

### Breaking changes

- `AssignRoleToUser::getActorId()` and `RoleAssignedToUser::getActorId()` now return `UserId|SystemId`.
  Callers that require `UserId` must check the returned type. Existing `UserId` construction and canonical
  payloads are unchanged. System assignments preserve `SystemId` in configured atomic audit and post-commit
  events without granting authority. See [User membership actors](docs/role-membership-contracts.md#user-membership-actors).

## [0.9.0] - 2026-11-18

Prepared on this date; see the [release overview](docs/release-0.9.0.md) for scope and publication status.

### Breaking changes

- `CancelEmailChange` now requires the exact `EmailChangeGrantId` (`email_change_grant_id`) for self-service and
  administrative cancellation. Delayed intent cannot cancel a newer request, even for the same address.
  `FindCredentialDeliveryStatus` exposes that request ID for the exact email-change delivery, and `null` for
  other purposes. See [caller and read admission](docs/credential-delivery.md#cancel-the-exact-email-change-request-unreleased).

- `EmailChangeGrant::issue()` now requires `EmailChangeRequestOrigin`. Persist, hydrate and preserve the original
  requester and protected canonical old mailbox with the exact grant/reservation generation, even if participation
  is off. No compatibility defaults or backfill. See [email-change composition](docs/credential-delivery.md#atomic-email-change-notification-intent-unreleased).

- `CorrectPendingInvitationHandler` and `RecoverPendingRegistrationHandler` no longer take their former
  authorization ports. Remove the constructor arguments, port bindings and obsolete denial catches. Before
  trusted dispatch, every consumer entry must authenticate the real caller and check operation permission
  for the exact target. An admitted ordinary request may finish after permission is removed; new requests check
  again. Business fences, atomic configured audit and command/event payloads are unchanged. See the
  [caller contracts](docs/user-lifecycle-contracts.md) and [recovery guide](docs/registration-recovery.md).

### Added

- Optional typed consumer participation stages required request and confirmation notification intent on the actual
  package transaction, alongside enabled audit. No new provider calls or Command/Event fields. Consumer storage,
  delivery, recovery and operational qualification remain consumer-owned.

- Current [portable admission reconciliation](docs/http-permission-admission.md#current-portable-admission-reconciliation-unreleased)
  connects existing Feature-only, Permission-only and combined evidence across Slim, Yii 3, Symfony, Laravel and CI4.
  No production behavior or new tests are added. Common remains `^1.5.1`; CI4's amended Feature/combined unit boundary
  and separate Permission-native proof remain distinct. Consumer registration, authentication, storage, safe sinks
  and native runtime qualification are not supplied by the package evidence.

- Portable `RequiresPermission` integration through the optional CodeIgniter 4 Permission before-filter. Effective
  class/method/repeatable/inherited/overridden and trusted route requirements compose through the existing inward
  admission, without Feature services or redundant route declarations. Explicit mode conflicts fail before
  authentication. Both CI4 gates reuse one native matched-action resolver and the existing safe JSON error owner.
  New Permission-native fixtures qualify selected routing/aliases/short-circuit, User/Agent authority and safe
  downstream errors; the removed Feature journeys remain removed. See [CI4 composition](docs/codeigniter-permission-admission.md)
  for supported forms, construction/lifetime/error limits and separate consumer duties. Explicit `SafeNativeLogger`
  service selection now sends native diagnostics to that same redaction owner before raw native formatting/cache,
  including swallowed Attribute constructor faults; selected-loop sink failures get finite unreported fallback.
  Production-style Permission subprocesses qualify this path, not CI4 testing-mode logger bypass or global/non-JSON safety.

- Portable `RequiresPermission` enforcement through the existing optional Laravel Permission middleware.
  Attribute-only protection, inherited/overridden requirements and protected route additions use the shared pure
  resolver; explicit PUBLIC/AUTHENTICATED conflicts reject before authentication. Native route identity, early
  validation denial and request-owned User/Agent authority remain intact. Cooperating Feature gates share one
  authentication/nonce without accepting copied context. Common remains the sole selected safe-error owner.
  See [Laravel composition](docs/laravel-permission-admission.md) for supported forms and construction/runtime limits.

- Integrated [audit outcome inventory](https://github.com/johnnickell/fight-access-control/blob/b2d2c8a0fe041a0d950df4d12daa0b9e44892808/docs/audit-outcome-coverage.md) for every current handler and related
  synchronous/worker outcome, with current family proof and ordinary Role/shared-transaction examples. All covered
  owners now support optional nullable audit storage, including formerly mandatory writers. Mixed per-owner
  composition and later opt-in without backfill are explicit. **Pre-v1:** update current constructor/provenance and
  typed persisted mappings directly; enabled adapters must reject unsupported evidence. Void Agent issuance and
  authorized outcome Queries preserve committed issuance despite publisher failure without returned/reconstructed
  warnings. Package models do not qualify actual consumer connections/locks/processes, sinks/keys, restoration or
  activation/use and do not authorize consumer workaround removal, schema operations or deployment.

- Portable `RequiresPermission` enforcement through the existing optional Symfony Permission subscriber. Effective
  class/method/repeatable/inherited and route requirements accumulate without redundant route declarations; explicit
  PUBLIC/AUTHENTICATED conflicts reject before authentication. Trusted native controller association is checked before
  validation. Permission-only needs no Feature services; combined gates share request-owned authentication without
  replaying Agent nonces. Native IsGranted remains independent. See [Symfony composition](docs/symfony-permission-admission.md)
  for supported forms, early-construction limits and consumer-owned safe-error/bootstrap obligations.

- Optional portable Permission admission through PSR-15, qualified separately with Slim and Yii 3. Effective
  class/method/repeated/inherited Attributes and protected route additions use existing inward admission without
  Feature activation. **Pre-v1:** construct `PermissionMiddleware` with `PermissionRequirements`, a trusted native
  selected-action callback and the existing authority factory/shared request authentication; the declaration-only
  constructor is removed. Missing/conflicting metadata fails closed before protected work. Supported Slim/Yii
  entry recipes clone the concrete Slim PSR-7 request and strip copied context before every independent dispatch,
  isolating nested same-object reentry while adjacent gates still share one authentication/nonce. Consumer routes,
  authentication, storage, sinks and target scope still require qualification. See
  [HTTP composition](docs/http-permission-admission.md#portable-permission-admission-unreleased).
- Optional native CodeIgniter 4 Feature before-filter admission with cumulative trusted action/route requirements,
  fresh shared Feature evaluation and generic 404 only for ordinary unavailability. Feature-only registration needs
  no Permission filter. Both gates share request-owned provider selection and preserve each other's restrictions,
  using the existing Common-backed safe JSON loop/responder without another reporter or evaluator.
  **Pre-v1:** construct CI4 PermissionFilter with the shared RequestAuthentication instead of a separate authority
  closure/context map. Consumer aliases, bootstrap, authentication and JSON/outer-lifecycle qualification remain
  explicit; no auto-registration, grant, scanner or production consumer qualification is added.
  See [native Feature composition](docs/codeigniter-feature-admission.md).

- Optional final nullable audit storage and direct typed originating User/Agent/System provenance for all three Agent
  material maintenance paths. Real rewrap, permanent material failure, expiry and cleanup acknowledgement record
  bounded original relationships, operation revisions, scoped key and trusted outcome time in their actual write
  transaction. No-change adds none; audit failure cannot undo external cleanup and retains exact-tuple recovery.
  Expiry reached through rewrap needs no target-key admission. **Pre-v1:** consumers opting in must map new
  maintenance actions/facts and qualify the real shared audit connection and sink recovery. Null disables durable
  audit, not existing authority/fences. No backfill, Event, physical-key operation or consumer qualification is added.
  See [maintenance composition](docs/agent-delivery-maintenance.md#optional-atomic-maintenance-audit-unreleased).

- Optional last nullable audit storage for Agent delivery outcomes and delegating scheduler recovery. Enabled
  evidence joins the actual delivery/claim-terminalization transaction with retained typed origin, credential/delivery
  relationships, scoped original operation key, actual revisions and trusted outcome time. Claims/admissions/polls
  and unchanged receipt reconciliation add none. Audit failure rolls back staged state/evidence, never an external
  send; receipt-first recovery and both uncertain outcomes remain. **Pre-v1:** map four delivery actions and complete
  `AuditAgentDeliveryOutcome` facts and qualify the shared connection/fences and sink before opt-in. Omitted/null
  disables durability, not current worker authorization; no fallback actor, Event, backfill or schema operation.
  See [delivery audit composition](docs/agent-credential-delivery.md#optional-atomic-delivery-audit-unreleased).

- Optional last nullable audit repository for Agent credential revocation. Enabled typed evidence commits with
  authority retirement and original-delivery cancellation; omitted/null disables durable audit, not required actor,
  caller policy or writer fences. Exact credential state/revision and trusted revocation time remain; unavailable
  operation correlation is not fabricated. Audit failure rolls back staged state; uncertain acknowledgement and
  ordinary post-commit publication faults still throw, preserving committed evidence and the primary fault.
  **Pre-v1:** move audit storage to the final constructor position and qualify the actual shared connection before
  opt-in. No backfill, grants or consumer data operation is supplied. See
  [revocation composition](docs/agent-credential-retirement.md#optional-atomic-revocation-audit-unreleased).

- Optional last nullable audit repository for recoverable Agent provision/rotation Commands. Enabled evidence joins
  issuance/reservation and rotation retirement in the same transaction, with original typed provenance and actual
  operation revision. Origin is retained independently of audit through current hydration/copies/tombstones; retries
  and later opt-in never backfill evidence or overwrite attribution. **Pre-v1:** update handler argument order,
  operation origin kind/UUID persistence and `AuditAgentOutcome`'s required nullable `operation_revision` mapping.
  Omitted/null disables durable audit, not authorization, fences or recovery. Void Commands/authorized outcome Queries
  and uncertainty remain; publication failure cannot hide committed issuance. Consumers qualify real connections and
  storage; no migration, schema/data operation or deployment is supplied. See
  [issuance audit composition](docs/agent-provisioning-operations.md#optional-atomic-issuance-audit-unreleased).

- Optional last nullable audit storage for complete managed-policy reconciliation, with explicit typed originating
  actor, one record per meaningfully changed Role/Permission, actual Role incarnation/revisions and memberships,
  trusted reconciliation time and message correlation. State/evidence commit or roll back as one batch; unchanged
  items remain unaudited and the existing summary Event still publishes. **Pre-v1:** map nullable Command actor-kind/ID
  fields and new managed Role evidence actions/facts, and qualify the actual shared transaction before opt-in.
  Disabled audit makes no durability promise. No Feature mutation, new authority, compatibility reader or backfill
  is added. See [reconciliation composition](docs/operation-outcomes.md#optional-atomic-reconciliation-audit-unreleased).

- Optional last nullable audit repository for code-defined Feature provisioning. Enabled creation explicitly records
  one typed initial Feature/Permission outcome inside the whole batch transaction, with trusted Clock time and shared
  incoming message correlation. Empty/all-existing passes need no audit-only actor; disabled auditing makes no durable
  evidence promise. Preserve authoritative retries, atomic reference/uniqueness guards and ordinary publication faults.
  **Pre-v1 consumer obligation:** supply the new required Clock dependency, update the canonical Command/schema's
  paired nullable `actor_kind`/`actor_id` fields, and qualify the real shared audit connection/mapping. Autonomous
  callers supply fixed-nil SystemId once per Command without replacing User/Agent origins. No aliases, backfill,
  migration, grants or reliable event delivery are added. See [provisioning composition](docs/feature-provisioning.md#optional-atomic-audit-unreleased).

- Optional last nullable audit storage for Feature status and Permission-binding changes, with explicit typed
  originating provenance, actual revisions/relationships, trusted outcome time and message correlation in the
  owning transaction. Validated no-change adds no evidence; configured failure rolls back, and committed evidence
  survives ordinary publication failure. **Pre-v1:** both setting handlers now require Clock before the Unit of
  Work; update current callers and nullable actor-kind/ID payload mappings, and qualify the actual shared connection
  before opt-in. Disabled audit makes no durable-evidence promise; no authorization, backfill or schema operation
  is supplied. See [Feature setting audit](docs/feature-management.md#optional-atomic-setting-audit-unreleased).

- Optional final nullable audit repository for manual Feature creation and guarded retirement. Enabled evidence joins
  the mutation/reference transaction with typed origin/Feature/Permission, trusted outcome time, actual initial/prior
  revisions and incoming message correlation. **Pre-v1 caller change:** inject Application Clock before the UoW and
  update canonical CreateFeature/RemoveFeature payloads with nullable actor kind/UUID. Enabled work requires explicit
  provenance before mutation; disabled composition needs no audit-only input. Existing uniqueness, complete CURRENT
  discovery, full-state CAS, reference guards and ordinary failure behavior remain. Consumers qualify current mapping
  and the actual shared connection; no backfill, schema operation or authority is added. See
  [Feature lifecycle composition](docs/feature-management.md#optional-manual-lifecycle-audit-unreleased).

- Optional last nullable audit repository for direct Agent Permission grant, revocation and complete replacement.
  Handlers own the single assignment/evidence transaction; the internal coordinator no longer commits. Enabled
  evidence records actual assignment revisions, changed typed relationships, transition time and message correlation.
  No-ops add none; configured audit failure rolls back, and ordinary publication failure leaves committed evidence.
  Consumers must qualify current mappings and shared connections; omitted/null makes no durable-audit promise.
  No legacy reader, backfill, schema operation or implicit authorization is supplied. See
  [Agent Permission audit composition](docs/agent-administration-contracts.md#optional-direct-permission-audit-composition-unreleased).

- Optional final audit repository for Agent name updates. Enabled `agent.name_changed` evidence joins the rename
  transaction with the existing typed User/Agent initiator, Agent subject, exact persisted changedAt and message ID.
  Bounded facts omit names and fabricated revisions. No-op adds none; audit failure rolls back and committed evidence
  survives publication failure without a success acknowledgement. Omitted/null disables durable audit intentionally.
  **Pre-v1 consumer obligation:** support the new action/facts mapping and qualify the actual shared connection before
  opt-in; no backfill or new authority is supplied. See [name-update composition](docs/agent-name-updates.md#optional-atomic-name-change-audit-unreleased).

- Optional final audit storage for User Role assignment/removal. Enabled evidence joins the membership transaction
  with the required originating User actor, actual assignment-counter transition, typed Role/reference revision,
  trusted outcome time and message correlation. Validated retries add none; User-state, reserved identity, reference/
  CAS and ordinary failure behavior remain. **Pre-v1 consumer obligation:** opt in per handler, map the current typed
  evidence on the actual shared connection and qualify storage/fences; no compatibility reader, backfill or schema
  change is supplied. Command/Event payloads remain unchanged. See
  [User membership composition](docs/role-membership-contracts.md#optional-user-membership-audit-composition).

- Optional final audit storage for custom Role Permission grants and revocations. Enabled evidence joins the Role
  mutation transaction and records the related Permission, exact Role incarnation/revisions, outcome time and actual
  message ID. Validated no-change creates no evidence; existing required typed actors, eligibility and fences remain.
  **Pre-v1 consumer obligation:** opt in explicitly and support the current typed evidence mapping on the same
  transaction connection; no legacy mapping, backfill or automatic consumer adoption is provided. Command/Event
  payloads remain unchanged. See [Role Permission composition](docs/role-membership-contracts.md#optional-role-permission-audit-composition).

- Optional final audit repository for custom Role creation, rename and removal. Enabled evidence joins ordinary
  mutation transactions with the existing typed User actor, actual incarnation/revisions, outcome time and message
  correlation. Validated same-name rename adds none; audit failure rolls back, uncertain outcomes remain uncertain,
  and committed evidence survives ordinary publication failure. Omitted/null makes no durable-audit promise.
  Consumers must qualify current evidence mappings and the actual shared connection before adoption; see
  [Role composition](docs/role-revisions.md#optional-lifecycle-audit-unreleased).

- Optional audit storage for email-change request, cancellation, delivery and expiry. Audit is last for cancellation,
  delivery and expiry; the request handler takes it before the final optional participant. Self-service and
  administrative outcomes share current request/cancel action values; expiry records atomic User/grant release.
  Breaking pre-v1 changes require updated constructor wiring, replace administrative-only action spellings and require
  typed actor-kind/UUID expiry Command/Event payloads. Update callers and mappings directly. Claims, external
  sends, recovery and ordinary failure propagation remain unchanged; synchronous
  confirmation is separately owned. See [email-change composition](docs/credential-delivery.md#optional-email-change-audit-composition-unreleased).

- Optional final audit storage for password-reset request, delivery and expiry. Enabled expiry records atomic typed
  material-expiry evidence; public ineligible requests remain concealed no-work. **Breaking pre-v1 composition:** move
  request/delivery audit arguments to the end, and replace string expiry actors with typed kind/UUID Command/Event
  provenance. Claims, external sends, recovery authority, uncertainty and ordinary notification failures retain their
  existing boundaries. Synchronous password change/reset is separate. See
  [reset composition](docs/credential-delivery.md#optional-password-reset-audit-composition-unreleased).

- Scoped Agent execution/timeline admission through Common's real summary/list/get/phase/activity handlers.
  Direct read Permissions intersect trusted consumer relationships; independent reference Permissions cannot
  grant bodies or widen scope. Require Common **^1.5.1** for activity-scoped aggregate/derived-inspection correction;
  v1.5.0 supplied the APIs but was insufficient for this guarantee. Consumers retain invocation-stability and
  real persistence/authority-writer race qualification. See [execution reads](docs/agent-execution-reads.md).

- Optional final audit repository composition for invitation delivery, resend, retry and expiry. Enabled outcome
  evidence joins the actual mutation transaction; disabled composition makes no durable-audit promise. Expiry now
  records committed material expiry with typed actor kind/UUID Command/Event payloads. This breaks the formerly
  second audit constructor argument and string expiry actor contract; update callers directly. Separate claims,
  external sends, recovery and ordinary post-commit failure behavior remain unchanged. See
  [invitation composition](docs/credential-delivery.md#optional-invitation-audit-composition-unreleased).

- Optional Agent-protected Common Prompt list/get composition with exact immutable definition associations,
  nonempty conjunctive direct Permissions and trusted request-local authority. Common retains lazy content,
  validation, safe bounded failures and private zero-TTL responses; Query data and linked Resource/Skill targets
  need independent admission. See [Prompt authorization](docs/agent-prompt-authorization.md).

- Optional native Laravel Feature middleware consumes effective inherited/class/method/route restrictions before
  protected validation/action work, independently of Permission activation. Cooperating gates share trusted
  request authentication and one Agent nonce; ordinary OFF/unmet PREVIEW becomes generic 404 while faults retain
  Common's safe native owner. See [Laravel Feature composition](docs/laravel-feature-admission.md) for supported
  forms, real construction/lifetime limits and consumer-owned qualification.

- Optional native Symfony Feature admission before lazy controller resolution, independently selectable from
  PermissionSubscriber. Shared effective declarations and dispatch-owned authentication preserve inherited gates,
  trusted controller association and one Agent nonce across cooperating checks. Ordinary OFF/unmet PREVIEW is generic
  404; faults retain Common's safe native owner. See [Symfony Feature composition](docs/symfony-feature-admission.md)
  for actual lifecycle, optional component and consumer limits.

- Optional Feature-only PSR-15 admission with shared inward restrictions, separately exercised real Slim/Yii 3
  bindings, effective inherited requirements and trusted request-owned User/Agent/anonymous context. Cooperating
  Permission gates share one authentication selection without trusting copied attributes or replaying Agent nonces.
  Only ordinary OFF/unmet PREVIEW yields generic 404; binding/configuration/provider faults remain safe errors under
  Common's existing reporting owner. See [Feature HTTP composition](docs/http-feature-admission.md).

- Portable repeatable class/method `RequiresPermission` and effective `PermissionRequirements`, reusing shared
  selected-action ancestry. Attribute-only protection and trusted route conjunction preserve parent gates, validate
  before deduplication and reject conflicting explicit modes without changing raw declaration or admission rules.
  Pure metadata only: no automatic native enforcement, Feature dependency or new grant. See
  [Permission declarations](docs/permission-requirements.md).
- Effective Feature requirements bound to trusted selected class/method, inherited/overridden/invokable or closure
  actions, with one reusable pure ancestry mechanism. Class, method, parent and explicit route gates accumulate;
  validation precedes deduplication. Scoped fixture discovery and actual preparation/provisioning/retirement callers
  account for all declarations. No production scanner or Permission grant is supplied; optional native enforcement is separately described above. See
  [Feature declarations](docs/feature-references.md).
- Optional route-bound PSR-15 Permission admission with shared inward declarations and trusted User/Agent authority
  selection, separately qualified Slim/Yii 3 composition, request isolation and Common-owned safe HTTP errors.
  No routes, credentials, grants or framework bootstrap are installed. See [HTTP admission](docs/http-permission-admission.md).
- Explicit trusted Agent continuation bindings and synchronized bounded-action admission, with original credential,
  current direct Permission and consumer-scope revalidation. Request snapshots and nonce behavior are unchanged;
  worker handoff and composite fences require qualified consumer implementations. See
  [continuation composition](docs/agent-continuation-authorization.md). No live/Task runtime or release is supplied.

### Changed

- **Breaking pre-v1 synchronous audit composition:** UserAuthentication, SessionLifecycle, PasswordManagement
  and RevokeSessionHandler take optional nullable audit storage last. EmailChangeConfirmation takes it before the
  final optional participant. Omission/null disables durable evidence; configured failure aborts the coupled
  outcome. Activation/login/rotation/logout and self-service revocation now join the existing password/email/admin
  paths. Explicit typed provenance is required for enabled
  activation, logout, reset, confirmation and terminal replay revocation, never inferred from a target or old
  credential. Committed replay revocation is evidenced before outward refusal; benign conflicts and helper no-change
  create no duplicate evidence. Consumer mappings must admit the new actions/authentication facts; no backfill or
  compatibility reader is supplied. See [synchronous composition](docs/user-authentication.md#optional-atomic-audit).
- **Breaking pre-v1 User lifecycle constructor order:** InvitePendingUser, RegisterUser, CorrectPendingInvitation,
  RecoverPendingRegistration, EnableUser, DisableUser, DeleteUser and RestoreUser handlers now take optional nullable
  audit storage last. Omitted/null disables durable evidence; configured write failure still aborts the atomic
  outcome. Existing typed actors, public-registration AnonymousId, target/default-Role/CAS checks, coupled effects
  and ordinary post-commit failure behavior remain. Other audit families are unchanged. See
  [lifecycle composition](docs/user-lifecycle-contracts.md#optional-account-audit-composition).
- **Breaking pre-v1 audit evidence contract:** replace actor/action strings and arbitrary context with direct typed
  originating identities, finite subjects/actions, unique evidence identity, trusted outcome time, actual revisions,
  relationships/correlation and admitted facts across existing writers. Current invitation/reset messages persist
  actor kind plus ID; synchronous reset/confirmation require explicit origin for enabled audited mutations.
  Agent authorization returns typed originating attribution separately from real-invoker policy. Update current
  callers, hydration and consumer persistence mapping directly; no old-shape reader or backfill is supplied.
  Existing transaction, recovery and publication policies remain. The account lifecycle optional wiring is
  described above. The release also includes the separate family wiring listed under Added. See
  [typed evidence](docs/audit-evidence.md).
- Adopt the canonical MCP contracts first qualified on published Common `^1.5.0` foundation and HTTP adapter spellings and Skill getters, with
  exact-minimum and ordinary composition proof at that checkpoint. The v0.9.0 floor is `^1.5.1`. Upstream runtime identity, profile/Resource/Skill output,
  validation, independent authority, nonce/request lifetimes and transaction/publication behavior remain.
  No future MCP family or consumer deployment is qualified. See the [contract inventory](https://github.com/johnnickell/fight-access-control/blob/b2d2c8a0fe041a0d950df4d12daa0b9e44892808/docs/common-contracts.md).
- **Ordinary HTTP composition:** use the release's Common `^1.5.1` floor and, when selected, Symfony Routing/Security HTTP
  `^8.1.11`; qualify typed 404/409/412/422 versus internal
  500, private structured validation, required metadata and one safe reporting/fallback owner. Symfony composition
  must explicitly select `handleAllThrowables: true` for PHP Errors to enter safe dispatch. Its event-map static
  contract is precise; public constructors/named arguments, permission/nonce/scope and protocol boundaries remain.
  Update current nullable-result/catch and safe-handler composition directly, without compatibility mode. See
  [ordinary HTTP contracts](docs/ordinary-http-failures.md). No consumer readiness or release is implied.
- **Breaking pre-v1 payload metadata alignment:** complete current Agent issuance/status/profile and Feature
  payload components, retain explicit credential-status absence and confirmed/indeterminate operation states,
  constrain browser output to its safe fields, and align optional relationships, canonical names/session reasons and
  native empty payload/ordering shapes. Default generated OpenAPI 3.1 tests validate real values and invalid
  samples; FeatureFlag now permits repeated class/method declarations and remains declaration-only. Recompose consumer documents
  and regenerate clients as appropriate; no endpoint, generic failure policy or compatibility mode is supplied. See the [current payload map](https://github.com/johnnickell/fight-access-control/blob/b2d2c8a0fe041a0d950df4d12daa0b9e44892808/docs/public-payload-catalog.md).
- **Breaking pre-v1 human credential worker failures:** eleven void request/worker handlers now distinguish known
  Common Application conflict/not-found/permission intent from internal lookup and claim faults. Preserve generic
  reset no-work, distinct family authority/expiry, outside-transaction provider retry classification and ordinary
  post-commit publication behavior. Invocation purposes and internal result contracts are precise; concrete ciphers
  must mark sensitive plaintext parameters. Update catches/composition directly. See
  [request and worker contracts](docs/credential-delivery.md#request-and-worker-contracts-unreleased).
- **Breaking pre-v1 User lifecycle Application contracts:** eight void handlers distinguish deliberate missing User,
  target denial, state conflict and explicit recovery-generation precondition failure using Common Application
  categories. Wrong identities/correlations, broken registration configuration and unknown faults remain internal.
  Update affected catches and named generator/cipher/recovery-authorization arguments directly; repository
  nullability, Domain transitions, success wire shapes, atomic audit/fences and commit/publication outcomes remain.
  See [current lifecycle contracts](docs/user-lifecycle-contracts.md). Consumer qualification remains separate.
- **Breaking pre-v1 credential status contract:** optional invitation/exact delivery status Queries now return a safe
  View or explicit `CredentialDeliveryAbsent`, not null. Invitation Views require/expose recorded activation origin.
  Discovery validates each bounded purpose-family batch before legitimate deterministic global top-N selection.
  Update callers, View constructors and composed schemas directly; repository lookups remain nullable and all four
  Queries remain advisory/read-only, with unchanged authority, recovery and expiry policy. See
  [current contracts](docs/credential-delivery.md#explicit-status-and-bounded-discovery-unreleased).
- **Breaking pre-v1 required-resource Query contract:** `GetUserById`, `GetRoleById`, `GetPermissionById`,
  `GetAgentById` and `GetAgentProfile` return non-null safe Views or Common Application `ResourceNotFound`;
  `GetFeatureById` uses that same deliberate absence category instead of Domain `FeatureNotFoundException`.
  All six reject wrong returned identities as internal faults. Nullable repositories, absent/revoked profile
  concealment, authorization, exact Agent Permissions, Role revisions and Feature missing-binding data remain.
  Update nullable callers/catches and explicit profile Tool failure bindings directly, without compatibility mode.
  See [required-resource Queries](docs/required-resource-queries.md).
- **Breaking pre-v1 Agent issuance caller contract:** replace direct provision/rotation services and their
  result/publication-warning types with immutable secret-free `ProvisionAgent` / `RotateAgentCredential` Commands
  and registered void handlers. Retain original key/request before dispatch; use authorized `GetAgentOperation`
  Query dispatch for original issuance/dispositions independently of execution timing. Serialized delay/restart/
  redelivery rechecks actual invoker/delegation and current transactional authority. Lost commit acknowledgement
  surfaces safe execution uncertainty; confirmed issuance remains queryable even if both publishers fail, without
  returned or reconstructed warnings. Canonical marker/bytes, atomic retirement/audit, bounded recovery and
  cohort/restoration fences remain. No facade, transport/broker requirement or consumer qualification is supplied.
  See [composition and outcomes](docs/agent-integration.md).
- **Breaking pre-v1 operation ownership:** moved `AgentCredentialOperation`, its owned Domain values, delivery,
  maintenance, Queries/View and failures into `Domain\AccessControl\AgentCredentialOperation`; Application workers,
  policy ports and query handlers mirror that aggregate. Material-bearing persistence is now
  `AgentCredentialOperationRepository`; the independent `AgentCredentialOperationReadRepository` exposes only safe
  status, due/maintenance selection, key inventory and cohort observation. Update imports and named arguments
  (`operationRepository` for writers, `operationReadRepository` for readers) directly; no aliases remain.
  Query-owned `AgentOperationView::fromOperation()` replaces aggregate `getStatus()` construction. Wire/schema
  shapes, original issuance, retained-key safety, atomic cancellation/audit, current authorization and
  cohort/restoration/claim/receipt fences remain unchanged. Actual consumer persistence qualification is not
  supplied. See [composition](docs/agent-integration.md#operation-ownership-and-readwrite-composition-unreleased).
- **Breaking pre-v1 synchronous User API:** replace `AuthenticationService` directly with
  `User\Authentication\UserAuthentication`, `RefreshSession\SessionLifecycle`, `User\PasswordManagement` and
  `EmailChangeGrant\EmailChangeConfirmation`. Each owns its actual transaction and only relevant dependencies;
  authentication/refresh share `User\Authentication\TokenIssuer`. No facade, alias or legacy mode remains.
  Sensitive inputs, safe token/conflict/void results, atomicity, recovery, audit, concurrent-writer defenses and
  post-commit failure behavior are unchanged. Failure notifications identify their current owner class/method.
  See [direct composition and before/after callers](docs/user-authentication.md). No consumer qualification or release.
- **Breaking pre-v1 User transitions:** activation, password change/reset and email confirmation now own their
  authentication-authority revision changes. Successful login uses `User::recordSuccessfulLogin()` with an optional
  verified rehash, advancing the persistence revision once without changing authenticationVersion or recovery
  authority. Standalone revision increment and password-rehash APIs are removed; update callers directly. Repository
  CAS, coupled session insertion, grant/session/audit atomicity and publication outcomes remain unchanged. See
  [User transition composition](docs/operation-outcomes.md#user-authentication-transitions-unreleased).
- **Breaking pre-v1 Agent rename semantics:** `AgentName::fromString()` now owns the existing provisioning name
  rule for both provisioning and rename: fixed Unicode White_Space edge trimming plus NUL, nonempty UTF-8 and at
  most 120 code points, case/internal whitespace preserved, no NFC conversion, U+200B/U+FEFF untrimmed. Rename
  intentionally replaces PHP `trim`; Unicode-space-only names now reject. The duplicate
  `AgentOperationCanonicalization::name()` API is removed without an alias or mode. Provisioning canonical marker
  **2**, valid request bytes, retained issuance/recovery and rename's authority/no-op/commit/publication fences
  remain unchanged. See [name updates](docs/agent-name-updates.md); no consumer migration or deployment is supplied.
- **Breaking pre-v1 PHP organization:** Agent Application collaborators now live in cohesive `Authentication`,
  `Credential`, `Delivery`, `Maintenance`, `Continuation` and `PermissionAssignment` homes; Feature discovery and
  authorization admission have matching capability homes. Repository/bus/dispatcher parameter and property names
  identify their capability, including named calls and maintained examples. Update imports and named arguments
  directly; no old-name aliases are supplied. Behavior, wire schemas, grants, nonce/transaction/failure/outcome
  contracts and Common dependencies are unchanged by this refactor.
- **Breaking pre-v1 MCP PHP homes:** moved Agent profile Tools/failure mappings, Tool Permission catalog/attribute
  and Tool/Resource/Skill bindings/catalogs/availability from Application to `Adapter/Mcp/{Tool,Resource,Skill}/Agent`.
  Update imports, registrations and attributes directly; no old-name aliases remain. Profile Tool named bus arguments
  are now `queryBus` and `synchronousCommandBus`. Wire IDs/schemas/results, actual Common invocation/buses,
  request-local authentication, inward Permission policy and synchronized continuation are unchanged. See
  [profile composition](docs/agent-profile-tools.md) and the linked family guides. No Common dependency adoption,
  consumer bootstrap, grants, release or deployment is supplied.
- Narrowed the Common minimum from `^1.3` to `^1.4` for tagged safe-error contracts. Native Slim/Yii dependencies
  remain optional production integrations and isolated dev fixtures. The final v0.9.0 Common floor is `^1.5.1`;
  see the [release overview](docs/release-0.9.0.md) for the current framework and consumer boundaries.

## [0.8.0] - 2026-10-21

Pre-v1 breaking Role and recovery contract release. See the [release and integration overview](docs/release-0.8.0.md).
This dated section prepares release notes; it is not evidence of signing, publication or consumer qualification.

### Changed

- Refreshed the package README with light/dark FIGHT Access Control identity, a versioned install command and
  focused integration/capability routes. Release preparation now checks README, Changelog, comparison links,
  Composer metadata and the versioned overview together through `./bin/release check-docs`; certification records
  the same preflight. See the [release runbook](docs/releasing.md). No package contract changes are introduced by
  this documentation/tooling update.
- **Breaking pre-v1 Role contracts:** detail/list Views require authoritative `revision`; custom rename/remove
  Commands require `expected_revision`. Persist validated incarnation/revision across every Role writer and hydration,
  include it in registration's complete Role comparisons, and implement non-writing transaction-duration
  `RoleRepository::validateCurrent()`. Stale intent raises typed `RoleConflictException`; fresh same-name no-ops
  do not write or publish success. Membership command inputs are unchanged. See
  [current Role composition](docs/role-revisions.md); no compatibility defaults or migrations are supplied.
- **Breaking pre-v1 composition:** password-reset generations require explicit persisted `RecoveryAuthority`;
  User repositories implement transaction-duration recovery validation. Reset workers require the shared User
  repository, and disable/delete handlers require the shared reset-grant repository. Current consumer wiring,
  complete-state persistence and qualification obligations are in
  [operation outcomes and recovery composition](docs/operation-outcomes.md).
- Operation notifications use coarse constant text and safe command/context evidence; best-effort failure notification
  preserves the primary throwable. Pre-commit rollback, post-commit publication and indeterminate-outcome boundaries
  remain explicit; consumers separately sanitize rethrown faults and protect every entry point. The recoverable Agent
  provision/rotation warning-result exception remains scoped to those operations.
- Managed-policy preview and apply share current reference eligibility. Preview remains a read-only snapshot, not a
  reservation or authorization; apply replans within the transaction and retains final expected-state/reference fences,
  complete rollback and post-commit publication semantics. No new caller payload or compatibility mode is added.
- Contributor routing documents optional Fight Agent OS workflows while keeping local instructions, independent
  assessment, package gates and effect-specific delivery authority self-contained.

## [0.7.0] - 2026-10-20

Pre-v1 breaking registration and delivery contract release. See the [release and integration overview](docs/release-0.7.0.md).
This dated section prepares release notes; it is not evidence of signing, publication or consumer qualification.

### Fixed

- Invitation delivery worker failure events retain safe command context with constant text instead of arbitrary
  storage/subscriber diagnostics. A failing failure notification cannot replace the original operation throwable,
  including on the registration subscriber path. Committed work remains recoverable; private invitation and
  at-least-once provider semantics are unchanged.

### Changed

- **Breaking pre-v1 contract:** activation grant issuance and hydration now require explicit immutable
  `ActivationOrigin` (`private_invitation` or `registration`). Consumer persistence and complete-state CAS must
  retain/compare it for the owned delivery generation; no legacy origin default or migration is supplied.
- `CredentialDeliveryInvocation` requires a fifth `?ActivationOrigin` argument, with the stored origin for activation
  and explicit null for reset/email change. Consumer providers select their own templates through
  `getActivationOrigin()`; purpose and delivery-ID idempotency remain unchanged through retry/restart/resend.
  Private correction rejects registration-origin work; deleted-to-pending restoration starts a new private invitation.
  Administrator registration recovery uses the distinct operation below.

- **Breaking pre-v1 recovery composition:** mandatory `UserRepository::replacePendingRegistration()` validates/fences
  complete pending User state through transaction completion, including unchanged-email reissue. Every User and
  activation-generation writer shares its transaction-duration fence. Protected `InvitationDeliveryStatusView` now
  requires/exposes `activation_delivery_id` for exact generation expectations; its schema is aligned. No old-contract
  fallback or migration is supplied.

### Added

- Administrator-only `RecoverPendingRegistration` / handler and post-commit `PendingRegistrationRecovered`. Exact
  actor/target authority is checked through mandatory `RegistrationRecoveryAuthorization` inside the transaction.
  Wrong-address correction and same-email activation reissue at/after expiry retain the existing pending User/Role set,
  revoke predecessor authority and atomically commit fresh registration-origin encrypted delivery plus audit.
  The existing subscriber routes recovery to the outside-transaction worker. Safe failure evidence, original-throwable
  rethrow, response-loss/uncertain-commit resolution, both-winner modeled races and generated schemas are covered.
  No anonymous recovery or real consumer qualification is claimed; see [recovery composition](docs/registration-recovery.md).
- Optional consumer-admitted `RegisterUser` / `RegisterUserHandler` and post-commit `UserRegistered`, distinct from
  private invitation. Required nonempty configured RoleNames resolve on every registration; all default Roles, pending
  User, registration-origin activation/encrypted delivery and audit commit atomically with email/reservation uniqueness.
  Safe failure events use constant text and preserve the original throwable even if notification fails. Scheduler
  recovery survives uncertain/lost responses and publication/provider faults; existing single-use activation retains
  the same User and Roles. Consumer exposure, public security/response, templates and actual persistence/mail
  qualification remain unexecuted. No anonymous recovery or enablement switch is added. See
  [registration composition and evidence](docs/user-registration.md).
- **Breaking pre-v1 repository integration:** mandatory `UserRepository::addWithRoleAssignments()` validates exact
  initial assignments and complete current Role snapshots under the transaction-duration creation-reference/name
  fence shared with every Role add/replace/remove path. Implement the current contract directly; no compatibility
  default, production Adapter or migration is supplied.
- Opt-in registration command/fact OpenAPI components and default-suite generated-schema, creation/reference-race,
  canonical-email lifecycle/reservation, rollback, restart, provider and same-User activation tests.
- Opt-in `Fight.AccessControl.ActivationOrigin` OpenAPI enum component, default-suite generated contract checks,
  consumer-bindable origin CAS/restart scenarios and controlled provider/failure recovery evidence. Actual consumer
  SQL, templates, workers and public-security qualification remain separate.

## [0.6.0] - 2026-10-19

Pre-v1 breaking composition change. See the [release and integration overview](docs/release-0.6.0.md).
This dated section prepares release notes; it is not evidence of signing, publication or consumer qualification.

### Fixed

- Invitation delivery retry rejects unusable activation authority at a fresh post-read transactional clock sample,
  including exact expiry, without changing retry state/audit or publishing retry-request facts. The existing safe
  `ActivationDeliveryNotRetryableException` remains caller-mappable even if failure notification throws. Current CAS,
  same-generation identity, rollback and post-commit/at-least-once delivery semantics remain unchanged. Expired work
  requires explicit fresh-grant resend, not retry; [composition and timing limits](docs/credential-delivery.md) apply.

### Changed

- **Breaking pre-v1 minor:** `RetryInvitationDeliveryHandler` now requires Clock as its fourth constructor argument,
  before EventDispatcher. Update consumer DI/factories; no compatibility default or fallback is supplied.
  Payloads, repository contracts, schema and idempotency formats are unchanged. Package verification
  is not real-consumer PostgreSQL/provider qualification, release publication or dependency adoption.

## [0.5.0] - 2026-10-06

Pre-v1 breaking contract release. See the [release and integration overview](docs/release-0.5.0.md).
This dated section prepares release notes; it is not evidence of signing, publication or consumer qualification.

### Added

- [Self-service Agent profile Tools](docs/agent-profile-tools.md): additive `GetAgentProfileTool` and
  `UpdateAgentProfileTool`, with distinct managed read/update Permission requirements and principal-only target and
  initiator. Exact `{agent_id, name}` output uses Common's derived JSON text; the updater requires synchronous void
  dispatch and acknowledges normalized input for real changes/no-ops without a compensating read. Safe expected-failure
  bindings and targeted Common/package composition tests preserve concealment and post-commit uncertainty. No endpoint,
  consumer qualification or persistence/API replacement is supplied.
- [Minimal Agent profiles](docs/agent-profile.md): `GetAgentProfile` returns only `{agent_id, name}` from a fresh
  ACTIVE Agent lookup; missing/revoked Agents return null. `AgentProfilePermissions::definitions()` supplies separate
  managed `ADMIN_SAFE` read/update definitions from stable consumer-owned IDs, without automatic grants.
- [Agent-protected MCP authorization](docs/agent-mcp-authorization.md): additive repeatable method-level
  `RequiresAgentPermission`, immutable registry-derived `AgentToolPermissionCatalog` and request-scoped
  `AgentToolAvailability`. Conjunctive direct-Permission decisions share one current Agent snapshot across Common
  discovery/invocation and re-resolve for later protected retries. Missing/malformed composition rejects; unknown or
  foreign definitions and unresolved/insufficient authority deny without protected work. Real Common-boundary tests
  cover private zero-TTL pages, concealment and retry ordering. No Tool, endpoint or consumer qualification is supplied.
- [Agent name updates](docs/agent-name-updates.md): typed User/Agent `AgentUpdateInitiator`, generic `UpdateAgent`,
  void synchronous handler and post-commit `AgentNameChanged`. The new mandatory `AgentRepository::rename(id, name, now)`
  samples its clock callback after current ACTIVE/operation/cohort admission and returns exact persisted time or null
  for a validated no-op, avoiding false stale-time rejection after waiting for another writer. Last committed name
  wins without replacing credentials or Permissions; no-op has no write/timestamp/fact. Generated additive command
  schemas and focused package race/rollback/publication evidence accompany the contract. Consumers must update and
  qualify adapters and protect all entry points. The generic handler supplies no administrator endpoint or legacy
  bridge; the separate profile Tools above reuse it. The required repository-interface addition is breaking.
- [Human credential expiry cleanup](docs/credential-expiry.md): bounded secret-free
  `FindExpiredCredentialDeliveries`/`ExpiredCredentialDelivery`, direct `ExpireInvitationDelivery` and post-commit
  `InvitationDeliveryExpired`. Existing reset delivery expiry and full email authority/reservation expiry now cover
  downtime, reclaimed failure history, terminal email delivery and every reachable User state. Default-suite public-port
  recovery/race and generated-schema tests accompany the contracts; consumer PostgreSQL/adoption remains unqualified.
- **Integration change:** all three human grant repositories must implement `findExpired(at, limit)`
  (1–100, eligibility before ordering/limiting). Email `replace()` covers exact next delivery or authority state and
  preserves the mandatory immutable User reservation-revision binding. `EmailChangeGrant::issue()` requires that
  positive binding as its seventh argument; persist/hydrate it and include it in complete-state CAS. Expiry serialization
  preserves fractional seconds and rejects inferred/relative or normalized-invalid timestamp payloads. Cleanup failure
  facts use safe constant text rather than arbitrary storage diagnostics while rethrowing the original fault.
  Additive query/result/command/fact schemas accompany these breaking current-contract changes. No old-release
  patch/backport or compatibility/migration bridge is supplied.
- [Guarded Feature retirement](docs/feature-retirement.md): `RemoveFeature` and post-commit `FeatureRemoved`,
  complete CURRENT-scope discovery of native and explicit references, and mandatory full-expected-state
  `FeatureRepository::remove()` under the shared transaction/reference fence. Later provisioning allocates a new
  identity OFF/1 with the current default; old requests cannot retarget it. Consumer-bindable retirement scenarios
  and a [complete Feature evidence inventory](https://github.com/johnnickell/fight-access-control/blob/46ffcf75f1e14dbc5b58a5049e05a600ce5cf8a0/docs/feature-evidence.md) distinguish package proof from real
  scanner/database/UI/runtime qualification. No deployment fencing, name tombstone or transport API is supplied.
- [Feature management](docs/feature-management.md): additive manual OFF creation, safe read/list views, atomic
  revision-checked status and testing-Permission edits, and post-commit facts. The Feature repository now requires
  paginated reads and a reference-fenced compare-and-replace operation; consumers must update persistence adapters
  and schema before adoption. No UI, transport API, consumer migration or partial release; guarded retirement
  is described separately above.
- [Feature availability](docs/feature-availability.md): additive read-only evaluator for fresh stored status and
  bound Permission identity against existing User/Agent snapshots or anonymous input. OFF/PREVIEW/ON return ordinary
  booleans; unknown Features, broken bindings and operational failures remain distinct. No action authorization,
  consumer adapter/enforcement or partial Feature release is supplied; management is described separately above.
- [Atomic Feature provisioning](docs/feature-provisioning.md): additive Feature identity/status/model and repository
  contracts, `ProvisionFeatures`/handler and post-commit `FeatureCreated` facts. Complete candidate discovery creates
  only missing names OFF in one transaction with an existing default Permission; rollback, uniqueness conflicts,
  uncertain commits and publication failure preserve storage-based retry and existing choices. Additive opt-in
  `Fight.AccessControl.ProvisionFeatures` schema and generated-contract tests. No activation-readiness claim,
  consumer adapter or reliable event delivery; evaluation and management are described separately above.
- Portable [Feature declarations and discovery](docs/feature-references.md): strict non-normalizing `FeatureName`,
  method-only nonrepeatable `FeatureFlag`, immutable name references and fail-closed candidate/current discovery
  results. Additive PHP metadata contracts only; no storage, provisioning, evaluation, scanner or runtime enforcement.

- [Current Agent integration guidance](docs/agent-integration.md) and the
  [complete scenario/evidence inventory](https://github.com/johnnickell/fight-access-control/blob/46ffcf75f1e14dbc5b58a5049e05a600ce5cf8a0/docs/agent-operation-evidence.md): all 25 proposal scenarios plus ratified
  outcome/bounds additions, current package test provenance, superseded legacy/upgrade obligations and explicit
  real-adapter/sink/authority/restore/activation gaps. Documentation only; no consumer qualification or release receipt.
- One [Agent operation canonical contract](https://github.com/johnnickell/fight-access-control/blob/46ffcf75f1e14dbc5b58a5049e05a600ce5cf8a0/docs/agent-canonical-upgrades.md) with fixed Unicode
  edge-whitespace normalization and marker `2`. Before first adoption, removed the speculative v1 reader,
  creation-version/reader-set selection and cross-version fixtures; request `canonicalize()` methods take no version
  argument. `AgentOperationContract` validates one `canonicalVersion` instead of creation/reader settings. Retry,
  status, lifecycle and cleanup retain original keys and issuance; unsupported markers fail closed. Consumer-bindable
  restart/safety scenarios accompany the behavior. The confirmed-operation OpenAPI schema permits only marker `2`.
  No backward-compatible shim, historical migration or runtime version choice is supplied.
- Explicit validated `Agent::reconstitute()` for persisted authority, without credential generation or fabricated
  correlation. Current active authentication and terminal revocation are preserved. See the
  [current Agent contract](docs/agent-current-contract.md).
- Authorized Agent delivery material rewrapping, retention expiry and replay-safe inert sink cleanup through
  `AgentDeliveryMaintenanceService`. Bounded `ListAgentDeliveryMaintenance` and global diagnostic
  `CountAgentDeliveryKeyReferences` queries are read-only; zero references never authorize physical key retirement.
  Opt-in schemas mirror the safe queries/results. See the [maintenance contract](docs/agent-delivery-maintenance.md).
- Reusable OpenAPI `DeliverPasswordReset`, `FindCredentialDeliveryStatus`, `FindDueCredentialDeliveries`, safe
  `CredentialDeliveryStatus` and `DueCredentialDelivery` components, plus an unpaginated due-work list and optional
  typed success envelopes. Generated delivery-contract and composition checks run in default PHPUnit, CI and build;
  release qualification reuses them. Runtime delivery and consumer authorization are unchanged.
- Bounded authorized `ListDueAgentDeliveries` queries and `AgentDeliveryRecoveryService` scheduler passes through
  the actual protected delivery path. Optional `AgentCredentialReceiptLookup` reconciles exact durable receipts
  before unnecessary materialization. Restart/uncertainty recovery preserves original issuance and secret identity.
  Due selection excludes obsolete slot reservations before limiting, preventing rejected predecessors from starving
  the current authorized delivery across scheduler restarts.
  See the [recovery contract](docs/agent-delivery-recovery.md).
- Opt-in OpenAPI discovery Query, shared safe Agent operation/issuance, bounded due-list and optional JSend schemas,
  with generated-contract integration coverage in the default PHPUnit/build pipeline.

- Authorized secret-free `GetAgentOperation` status queries with canonical array round trips, original issuance
  separated from recorded delivery/credential disposition, retained-key reads and honest indeterminate outcomes.
  See the [status contract](docs/agent-operation-status.md); status never grants secret access or launch.

### Changed

- **Breaking repository contract:** `PermissionRepository::hasFeatureReference()` and the final `remove()` guard
  cover every stored Feature, regardless of status or ordinary list pagination. Feature creation, rebinding and
  retirement share the transaction-duration reference fence with Permission removal and managed reconciliation.
  Consumers must implement and qualify these guards; package fixtures do not qualify a real database.
- **Dependency compatibility:** raise `johnnickell/fight-common` from `^1.2` to `^1.3` for the released
  MCP Tool metadata, registry, neutral availability and protected-interaction contracts. This narrowed minimum belongs
  in this pre-v1 minor release, not a patch/backport. The dependency bump itself changes no non-MCP API; other
  breaking changes below still apply.
- **Breaking:** `AgentOperationContract` requires explicit nullable `reconciledGeneration` from
  an independently trusted admission boundary for the exact active storage incarnation. Missing or mismatched evidence
  denies unsafe operations through existing cohort guards; a reconciled restore advances the generation so old delivery
  and cleanup acknowledgements remain invalid. Consumer-bindable restored-state scenarios retain independent sink
  receipts/tombstones/order. See [restoration safety](docs/agent-restoration-safety.md); no real consumer backup/restore,
  migration engine, automatic rollback detection or activation/use qualification is supplied.
- **Breaking:** Agent and operation repositories now require `getOperationContract()` with
  persisted versions, monotonic cohort generation, qualified local capabilities and a shared transaction-duration
  fence. Issuance, lifecycle, direct Agent Permission changes, discovery, delivery and maintenance reject incompatible
  composition. Delivery and cleanup authority epochs are cohort-bound; old admissions cannot acknowledge across a
  switch. Consumers must fence old binaries externally and qualify actual writers; no deployment proof is inferred.
  See the [cohort contract and switch guide](docs/agent-operation-cohorts.md).
- **Breaking:** Only the current pre-v1 contract is supported. Remove the legacy Agent mode, recovery
  marker/getter/View/schema field, adoption transition, raw aggregate rotation and lifecycle rejection-only `rotate()`.
  All lifecycle writes require current operation correlation and atomic cancellation. Hydration, authentication,
  authority fences, uncertain-commit/restart resolution and retained-key/order/receipt safety remain.
- **Breaking:** User delivery factories require explicit due time; claim and outcome methods require
  explicit token, occurrence/lease times and retry failure classification. Remove inferred transitions, purpose-specific
  `isRecoverable()` aliases and the obsolete `ConfirmPasswordResetDelivery` command/handler/OpenAPI component.
  Workers retain `PasswordResetDeliveryConfirmed` after a live-claim outcome commits. Historical migration guidance is
  retired; no old-data conversion or data reset is supplied.
- **Breaking:** `ManagedPolicyPlanner` requires an `AgentRepository`; remove the optional older
  constructor wiring and null-repository promotion branch. Authoritative protected-promotion membership checks remain.
- **Integration change:** operation adapters add `listMaintenance()`,
  `countDeliveryKeyReferences()` and exact-state `replaceMaintenance()`, persist `sinkCleaned`, and share key-version
  write/reference fences across all writers. Consumers implement maintenance authorization, bound ciphertext
  rewrapping and exact-tuple cleanup retaining permanent deduplication/order evidence. No production adapter or
  physical key-destruction capability is supplied; downstream consumer qualification remains required.
- **Breaking schema correction:** `InvitationDeliveryStatus.status` now matches the seven released
  credential-delivery states, adding `retry_pending`, `delivered`, `permanent_failure`, and `invalidated` while
  removing obsolete `failed` and `confirmed`. Its existing success-envelope reference is preserved. Enum narrowing
  requires this minor `0.x` release under ADR 0007; published v0.4.0 is not replaced.
  See [composition guidance](docs/openapi-composition.md).
- **Integration change:** repositories must implement read-only `listDueDeliveries()` and delivery
  authorization must implement `authorizeDiscovery()` as the real delegated worker. Live recovered admissions allow
  receipt reconciliation only; another invocation requires fresh confirmed admission. Recorded delivery with a lost
  sink entry/receipt returns `reconciliation_required` without rematerialization or automatic rotation.

- **Breaking:** `AgentCredentialRotationService` requires a retained scoped key, original target
  and predecessor ID/revision, registered destination and transactional `authorizeRotation()` authority. It commits
  one successor, pending protected delivery and audit with atomic predecessor cancellation. Retries resolve the
  original outcome; uncertain commits remain indeterminate and publication failures return typed safe warnings.
  `AgentCredentialRotationResult` exposes only safe metadata; the old lifecycle `rotate()` is removed.
  The revocation service drops obsolete generator/cipher constructor arguments but keeps its existing failure behavior.
  See the [rotation contract](docs/agent-rotation-operations.md). Package restoration is implemented;
  real consumer qualification remains separate.

- **Integration change:** operation repository adapters must implement `getStatusByKey()` and
  persist delivery/credential dispositions; authorization implementations must add side-effect-free `authorizeRead()`
  with current invoker/delegation, destination and target checks. No permissive fallback or consumer adapter is supplied.

- **Breaking (pre-1.0):** Agent provisioning now requires a retained scoped operation
  key and registered destination, with transactional consumer authorization. It atomically prepares encrypted delivery
  and returns safe issuance metadata, a distinct indeterminate outcome, or a typed publication warning after confirmed
  commit. Same-key retry does not issue again. The old raw-return provision signature is removed. See the
  [provisioning contract](docs/agent-provisioning-operations.md). Recoverable Agents require operation-aware rotation
  and atomic retirement. The current protocol includes package restoration guards, but does not establish release
  or real consumer qualification; see the integration/evidence guides above.

## [0.4.0] - 2026-09-27

The [v0.4.0 migration guide at release](https://github.com/johnnickell/fight-access-control/blob/380b134b35c722e6416787b13f5c20c64bd05388/docs/permission-tier-v0.4-migration.md)
records the requirements for that release, not the current upgrade policy.

### Changed

- **Breaking (pre-1.0):** Every Permission now has a non-null tier. Custom Permissions are always `ADMIN_SAFE`,
  and Permission read results serialize their tier. Consumers must update persistence mappings, hydrators, and
  projections for the non-null contract.
- **Breaking (pre-1.0):** Custom-Role grant/revoke handlers no longer accept the actor-only
  `RoleAdministrationAuthorization` port. Granting requires an authoritative `ADMIN_SAFE` Permission even on a
  no-op; Role repository adapters must fence Permission tier authority through custom-Role writes.
- **Breaking (pre-1.0):** Custom-Role create/rename/remove and User Role assign/remove handlers no longer accept
  actor-only authorization ports. The application builder must protect every entry point, including no-ops; command
  actor IDs remain provenance, not credentials. `ROLE_SUPER_ADMIN` is reserved for a uniquely authoritative managed
  Role; pending Users may receive it for bootstrap under ordinary assignment rules.
- **Breaking (pre-1.0):** Direct Agent grant/revoke/replace handlers no longer accept the actor-only
  `AgentPermissionAdministrationAuthorization` port. Grants and complete-set replacements require authoritative
  `ADMIN_SAFE` Permissions even on no-ops; Agent repository adapters must fence tier authority through assignment
  writes. Consumers protect every entry point.
- **Breaking (pre-1.0):** Managed policy permits protected Permissions only on authoritative managed
  `ROLE_SUPER_ADMIN`. Preview and reconciliation reject promotion while any custom Role, ordinary managed Role, or
  Agent holds the Permission, without automatically removing membership. Consumer repositories must share atomic
  grant/promotion fences, provide `AgentRepository::hasPermissionAssignment()`, and inject the Agent repository into
  `ManagedPolicyPlanner` for promotion.

## [0.3.0] - 2026-09-25

### Added

- Recoverable package-owned delivery state, deterministic due-work discovery, safe status queries, direct delivery
  handlers, and one provider-neutral typed outcome contract for invitation, password reset, and email change.

### Changed

- **Breaking (pre-1.0):** `InvitationDeliveryInvoker` and `EmailChangeDeliveryInvoker` are replaced by one
  `CredentialDeliveryProvider`; purpose-specific ciphers now decrypt claimed `EncryptedCredentialMaterial`, and grant
  repositories must persist complete claim/outcome state and implement deterministic due-work discovery on the shared
  transactional connection. See the [historical v0.3.0 migration guide](https://github.com/johnnickell/fight-access-control/blob/22ffab6452b2278b82df9b147e8949630b97355f/docs/credential-delivery-v0.3-migration.md).
- **Breaking (pre-1.0):** Transaction-aware public constructors now require Fight Common's supported
  `TransactionalUnitOfWork` contract instead of the deprecated `UnitOfWork` contract. Consumers must update their
  composition bindings; AccessControl does not provide a compatibility bridge or require the legacy standalone
  `commit()` method.

## [0.2.0] - 2026-09-13

### Added

- OpenAPI component metadata for consumer-owned `v0.2.0` documents.

## [0.1.0] - 2026-09-10

### Added

- Framework-neutral User invitation, activation, authentication, refresh-session, logout, password-reset,
  password-change, email-change, account-state, and account-recovery behavior.
- Role and Permission definition, assignment, reconciliation, administrative reads, immutable authenticated User
  authority, and retry-safe desired-state authorization changes.
- Agent provisioning, credential rotation and revocation, direct Permission authority, HMAC request
  authentication, replay protection, immutable authenticated Agent authority, and secret-free diagnostics.
- One final request-scoped `SecurityContext` over distinct User or Agent principals with shared immutable
  Permission snapshots and package-owned Role and Permission checks.
- Framework-neutral behavioral conformance support, package-boundary enforcement, deterministic repository
  tooling, and exact production-statement coverage.
- Repository-local product, security, architecture, contribution, and Git Flow authority under the MIT License.

[Unreleased]: https://github.com/johnnickell/fight-access-control/compare/v0.14.0...HEAD
[0.14.0]: https://github.com/johnnickell/fight-access-control/compare/v0.13.0...v0.14.0
[0.13.0]: https://github.com/johnnickell/fight-access-control/compare/v0.12.0...v0.13.0
[0.12.0]: https://github.com/johnnickell/fight-access-control/compare/v0.11.1...v0.12.0
[0.11.1]: https://github.com/johnnickell/fight-access-control/compare/v0.11.0...v0.11.1
[0.11.0]: https://github.com/johnnickell/fight-access-control/compare/v0.10.1...v0.11.0
[0.10.1]: https://github.com/johnnickell/fight-access-control/compare/v0.10.0...v0.10.1
[0.10.0]: https://github.com/johnnickell/fight-access-control/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/johnnickell/fight-access-control/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/johnnickell/fight-access-control/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/johnnickell/fight-access-control/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/johnnickell/fight-access-control/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/johnnickell/fight-access-control/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/johnnickell/fight-access-control/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/johnnickell/fight-access-control/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/johnnickell/fight-access-control/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/johnnickell/fight-access-control/releases/tag/v0.1.0
