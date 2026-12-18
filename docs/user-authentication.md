# Synchronous User authentication

Secret-bearing operations use direct Application capabilities, not serializable Commands or Queries. This is a
breaking pre-v1 replacement of `User\Security\AuthenticationService`; that class is removed without an alias,
forwarding facade or compatibility mode. Update imports, constructor bindings and named arguments directly.
The supported JWT profile and existing token/conflict/void result shapes remain unchanged.
[User and session wire and storage types](#user-and-session-wire-and-storage-types) describe current message validation, typed Role lists,
hydration and integer-counter limits without changing these synchronous capability homes.

[Super Admin bootstrap](super-admin-bootstrap.md) prepares a pending first account. Activation still uses the
synchronous User authentication boundary; bootstrap does not authenticate the operator or create a session.

## Planned starter HTTP composition

The [starter API baseline](../planning/starter-api-and-adapters.md#api-route-decisions) defines the target browser endpoints;
this package does not supply those routes. Protected API requests use JWT Bearer authentication; the refresh cookie does
not authorize them. The planned bodyless refresh and logout routes use the host-only refresh cookie and an exact trusted
`Origin` check. Login and activation produce token results through the synchronous services below; reset completion
revokes sessions and does not sign the User in. Responders own the token envelope, no-store headers, and cookie issuance
or clearing. Keep secret-bearing inputs and results out of the command bus, generated form metadata, and logs.

## User and session wire and storage types

Decode identities, email, enums and text as strings without coercion. Preserve required nullable wire fields,
including `RevokeSession.reason` and `UserRestored.activation_delivery_id`. Events require explicit RFC3339
instants with offsets, not inferred clocks; preserve each event's output precision. Pagination inputs use integers
and named string ordering maps. User and session repositories still return the aggregate or `null` on a lookup.

Persist the actual User Role list and revisions; validate identity elements before set comparison and do not
reconstruct missing values from lifecycle state. Authentication version is positive; the distinct authority,
assignment, reservation and canonical-email revisions are nonnegative. Persist exact instants for CAS, including
subseconds. Exhausted revisions reject changes without producing a successor.

Persist the current refresh credential **digest** and the ordered, duplicate-free list of used digests, never raw
credentials. Each digest is validated as exactly 64 lowercase hexadecimal characters; the list excludes the current
digest. The raw transport credential also has a separate 64-lowercase-hex-character format requirement. On hydration,
require a positive session authentication version and a nonnegative persistence revision. Rotation time is present
exactly when used history is nonempty and must equal last activity. Preserve `createdAt <= lastActivityAt < idleExpiresAt <= absoluteExpiresAt`.

Each rotation requires a fresh refresh credential: neither the current credential nor any credential previously
used in that session may be reused. `RefreshSession::getUsedCredentialDigests()` provides the ordered history for
storage; it does not expose raw credentials.

A digest may identify only one stored session, whether it is the current credential or retained used history.
Enforce this across all Users and sessions, including sessions that are no longer usable while their digests are
still stored. The coupled insert (`UserRepository::replaceAuthenticationAuthorityAndAddRefreshSession()`) and
rotation (`RefreshSessionRepository::replace()`) must enforce the same uniqueness rule as part of the atomic
write. A separate lookup before writing cannot prevent concurrent writers from claiming the same digest.
A collision returns `false`: neither the User update nor the session insert takes effect, or, for rotation, the
existing session stays unchanged. Current and used lookup must still resolve only the original session that owns
the digest.

If rotation is rejected and the predecessor is unchanged and still authoritative, `SessionLifecycle` tries one
fresh replacement. If that attempt is also rejected without a change, it throws `StateConflict` without issuing
tokens or revoking the session. This is not the browser conflict result that signals another request rotated the
credential. Concurrent rotation, revocation and replay retain their existing behavior.

The package's in-memory conformance tests show the expected repository behavior. Verify the same rule against
your own storage and transaction setup, including concurrent writers; the in-memory tests do not qualify a live
database.

Before the first rotation no predecessor can match. After rotation, only the latest used digest can match as a
retry, from the rotation instant inclusive to the conflict deadline (`rotatedAt + conflictWindow`) exclusive.
Earlier history remains replay evidence, not a benign conflict.

## Direct owners

All paths below are relative to `Fight\AccessControl\Application\AccessControl`.

| Owner | Synchronous inputs and result | Atomic effects and failure boundary |
| --- | --- | --- |
| `User\Authentication\UserAuthentication` | `activate(UserId, activationCredential, plainPassword, remember, actorId = null): TokenSet`; `login(email, plainPassword, remember): TokenSet` | Single-use activation or verified/throttled login, complete User successor and coupled session insertion. Publish `UserActivated`/`UserLoggedIn` only after commit; return tokens only after publication. |
| `RefreshSession\SessionLifecycle` | `refresh(refreshCredential, actorId = null): RefreshResult`; `logout(refreshCredential, actorId = null): void` | Rotation or secret-free bounded conflict; terminal replay commits revocation before outward refusal. Logout revokes only the selected current session and publishes `CurrentSessionLoggedOut` after commit. |
| `User\PasswordManagement` | `changePassword(authenticatedUserId, currentPassword, newPassword): void`; `resetPassword(userId, resetCredential, plainPassword, actorId = null): void` | Verify the current password or consume the current eligible reset grant, replace User authority, cancel recovery as applicable, revoke sessions and audit together. Publish `PasswordChanged`/`PasswordResetCompleted` after commit. |
| `EmailChangeGrant\EmailChangeConfirmation` | `confirmEmail(userId, emailChangeCredential, actorId = null): void` | Consume the current email grant, promote the pending identity, invalidate reset authority, revoke sessions, and stage configured notice intent and audit in one transaction. Publish `EmailChangeConfirmed` after commit. No token issuance. |

Passwords and presented credentials remain `SensitiveParameter` inputs. Keep them out of message DTOs, application
logs and diagnostic responses. Token results are immediate sensitive transport material, not serializable CQRS
messages. Existing browser/portable response projections are unchanged. Entry-point authentication, authorization,
throttling beyond the configured login port, response/log sanitization and secure transport remain consumer-owned.
An `authenticatedUserId` argument is a trusted caller assertion, not a new authentication mechanism.

Activation, email-change confirmation, and session refresh check expiry after reading authoritative state and
acquiring any locks needed for admission. Expiry is an admission deadline, not a commit deadline. Refresh still
checks current authority and expiry before retrying a rejected rotation.

Activation stages the User and refresh session before consuming the activation grant, matching the
[registration recovery](registration-recovery.md) User-before-grant write order. If the grant write loses,
the transaction rolls back the User and session changes; no activation audit or success event is recorded.

## Browser refresh conflicts

Each successful refresh rotates the credential. When tabs refresh at the same time, one request can win and
set the new shared refresh cookie. A losing request can receive `RefreshResult::conflict()`, which contains
no tokens. Do not clear cookies or sign the user out on conflict alone.

Wait until the browser has applied the winning response's cookie update, then retry with a new request so the
browser sends the updated cookie. Do not retry with the previous credential. If the winning response never
updates the cookie, this flow cannot recover the new credential.

## Optional atomic audit

All four direct owners and `RevokeSessionHandler` take optional
`?AuditEvidenceRepository $auditEvidenceRepository = null`. Email confirmation takes it before the optional
participant. Omission/null deliberately disables durable audit; configured write failure aborts the coupled transaction.

Enabled activation, reset completion, email confirmation, logout and terminal replay revocation require explicit
`UserId|AgentId|SystemId|AnonymousId` provenance before the first mutation. A target UserId or an old replayed
credential does not establish an authenticated origin. Trusted callers supply `$originatingActorId`; a deliberately
unauthenticated entry point may supply AnonymousId. Login and successful current-credential refresh use the verified
authoritative User; password change and session management retain their admitted authenticated actor. Provenance
grants no permission and never replaces credentials or existing administrative checks.

Disabled calls need no new audit-only actor. Enabled benign refresh conflicts and already-revoked logout helpers
need none either. Supply refresh provenance up front when terminal replay must be handled with auditing enabled.
Evidence records the actual committed replay revocation, not successful refresh or token receipt. Helpers return the
actual changed predecessor/successor (null predecessor for a concurrent winner/no-change) and never write evidence.
Administrative reasons remain required even when audit is disabled. With audit enabled, the same transaction
retains the exact trimmed explanation in the administrative revocation record, not in the success event.
Administrators must not enter secrets. See [typed evidence](audit-evidence.md).

## Explicit composition

These examples assume already qualified repositories and ports. All repositories, revocation collaborators and
`TransactionalUnitOfWork` must use the same persistence connection and required transaction-duration fences.
Do not use test doubles as production adapters.

Before, an email-only caller needed the broad 17-dependency `AuthenticationService` construction, including password
hashing/validation, throttle, activation grants, refresh generation, token encoding/policy and a dummy hash:

```php
$authenticationService->confirmEmail($userId, $emailChangeCredential);
$authenticationService->changePassword($authenticatedUserId, $currentPassword, $newPassword);
$authenticationService->resetPassword($userId, $resetCredential, $plainPassword);
$refreshResult = $authenticationService->refresh($refreshCredential);
$authenticationService->logout($refreshCredential);
```

After, construct only the owner needed by the caller. Email confirmation has seven required dependencies plus
optional audit storage and [atomic consumer participation](credential-delivery.md#atomic-email-change-notification-intent-unreleased).
It needs no password/token ports, throttle, activation repository or dummy hash:

```php
use Fight\AccessControl\Application\AccessControl\EmailChangeGrant\EmailChangeConfirmation;
use Fight\AccessControl\Application\AccessControl\RefreshSession\Service\SessionRevocationService;

$sessionRevocationService = new SessionRevocationService($refreshSessionRepository);
$emailChangeConfirmation = new EmailChangeConfirmation(
    userRepository: $userRepository,
    emailChangeGrantRepository: $emailChangeGrantRepository,
    passwordResetGrantRepository: $passwordResetGrantRepository,
    sessionRevocationService: $sessionRevocationService,
    unitOfWork: $unitOfWork,
    clock: $clock,
    eventDispatcher: $eventDispatcher,
    auditEvidenceRepository: $auditEvidenceRepository,
    emailChangeTransitionParticipant: $emailChangeTransitionParticipant
);
$emailChangeConfirmation->confirmEmail($userId, $emailChangeCredential, actorId: $confirmationActorId);
```

Password consumers need nine required dependencies plus optional audit storage, not email/activation grants,
throttle, token encoding/policy or
refresh generation. The configured dummy hash preserves uniform failed verification behavior:

```php
use Fight\AccessControl\Application\AccessControl\User\PasswordManagement;

$passwordManagement = new PasswordManagement(
    userRepository: $userRepository,
    passwordResetGrantRepository: $passwordResetGrantRepository,
    sessionRevocationService: $sessionRevocationService,
    unitOfWork: $unitOfWork,
    clock: $clock,
    passwordHasher: $passwordHasher,
    passwordValidator: $passwordValidator,
    dummyPasswordHash: $dummyPasswordHash,
    eventDispatcher: $eventDispatcher,
    auditEvidenceRepository: $auditEvidenceRepository
);
$passwordManagement->changePassword($authenticatedUserId, $currentPassword, $newPassword);
$passwordManagement->resetPassword($userId, $resetCredential, $plainPassword, actorId: $originatingActorId);
```

Token creation is one cohesive collaborator shared by authentication and refresh. `TokenIssuer` creates session
lifetimes and JWT/refresh results; it does not persist, commit, publish or authorize. Keep one configured
`AuthenticationTokenPolicy` shared with `SessionLifecycle`. The policy copies its configured intervals and returns a
copy of the refresh conflict interval, so changes to those values outside the policy do not change its deadlines.
The existing policy/result types stay in `User\Security`.
Session consumers need nine required dependencies and an optional audit repository, without password or grant ports:

```php
use Fight\AccessControl\Application\AccessControl\RefreshSession\SessionLifecycle;
use Fight\AccessControl\Application\AccessControl\User\Authentication\TokenIssuer;
use Fight\AccessControl\Application\AccessControl\User\Authentication\UserAuthentication;

$tokenIssuer = new TokenIssuer(tokenEncoder: $tokenEncoder, tokenPolicy: $tokenPolicy);
$sessionLifecycle = new SessionLifecycle(
    userRepository: $userRepository,
    refreshSessionRepository: $refreshSessionRepository,
    sessionRevocationService: $sessionRevocationService,
    unitOfWork: $unitOfWork,
    clock: $clock,
    refreshCredentialGenerator: $refreshCredentialGenerator,
    tokenIssuer: $tokenIssuer,
    tokenPolicy: $tokenPolicy,
    eventDispatcher: $eventDispatcher,
    auditEvidenceRepository: $auditEvidenceRepository
);
$refreshResult = $sessionLifecycle->refresh($refreshCredential, actorId: $originatingActorId);
$sessionLifecycle->logout($refreshCredential, actorId: $originatingActorId);

$authentication = new UserAuthentication(
    userRepository: $userRepository,
    activationGrantRepository: $activationGrantRepository,
    unitOfWork: $unitOfWork,
    clock: $clock,
    loginThrottle: $loginThrottle,
    refreshCredentialGenerator: $refreshCredentialGenerator,
    passwordHasher: $passwordHasher,
    passwordValidator: $passwordValidator,
    tokenIssuer: $tokenIssuer,
    dummyPasswordHash: $dummyPasswordHash,
    eventDispatcher: $eventDispatcher,
    auditEvidenceRepository: $auditEvidenceRepository
);
$tokens = $authentication->activate(
    $userId, $activationCredential, $plainPassword, $remember, actorId: $originatingActorId
);
$tokens = $authentication->login($email, $plainPassword, $remember);
```

Authentication has eleven required dependencies and optional audit storage; session insertion still uses
`UserRepository::replaceAuthenticationAuthorityAndAddRefreshSession()`. Supply the repository's coupled session
storage on the actual shared connection, not a second independent insert. Password/email owners remain substantive
use-case coordinators under their aggregate homes; no one-class helper directories or shared lifecycle facade are
needed. Normal non-sensitive Commands/Queries still traverse the configured buses, not injected handlers.

## Outcomes, races and evidence

The decomposition preserves dummy-hash/throttle/verified rehash, grant single use, security-versus-persistence
revisions, complete expected-state CAS, coupled insertion, session lifetimes and replay/conflict behavior.
[User transitions and recovery composition](operation-outcomes.md) define current authority and all-writer fences.
Enabled evidence joins these outcomes atomically; omitted/null storage makes no durable-audit promise.

Pre-commit faults roll back staged business/audit state. Lost commit acknowledgement remains indeterminate until
an authorized authoritative read resolves state. A post-commit publisher/subscriber fault still throws with committed
state retained; authentication does not inherit Agent issuance's returned-warning exception. Credential and state
refusals are generic except for the signed-in password-change outcome below. Unknown faults are not credential refusals.
Each owner emits best-effort `RedactedCommandFailed` with its current
fully qualified class and method, unchanged allowlisted context and operation-constant text. Notification faults
cannot replace the primary throwable. Consumers must still sanitize rethrown errors independently.

## Explicit failure and adapter contracts

Direct calls use Common Application `AuthenticationRequired` for deliberate unusable credentials,
missing/ineligible identity or grant, expired/consumed authority and generic password/email refusal, except for
`CurrentPasswordMismatch` below. No public response may distinguish the generic cases. Login throttle denial
remains the same generic authentication refusal, not an account-existence or rate-limit disclosure.
Malformed presented credentials are translated only at their value parser. Domain transition and hydration faults outside those known boundaries, storage/audit/token/
clock/provider faults and native contract failures stay internal; do not classify them by text or integer code.

### Wrong current password after session admission

This behavior change first shipped in [v0.12.0](release-0.12.0.md).
First admit the current session in the host and pass only that authenticated User's ID to `changePassword()`.
Catch [`Fight\AccessControl\Domain\AccessControl\User\Exception\CurrentPasswordMismatch`](../src/Domain/AccessControl/User/Exception/CurrentPasswordMismatch.php)
from that call to return a safe error on the current-password field without signing the User out. Map by type,
not by exception text. The package returns this refusal only after checking the expected active User's complete
state under the existing `UserRepository::validateRecoveryAuthority()` fence in the same transaction. This is a
read-only check against current storage, not another session admission. The adapter must hold the shared per-User
fence through transaction completion as described in [Recovery composition](operation-outcomes.md#shared-connection-and-all-writers).

Missing, ineligible or stale User authority still gives `AuthenticationRequired`; do not map it to a field error.
The same applies to authority lost at the password replacement. A rejected attempt does not change the password,
cancel a reset grant, revoke sessions, or publish `PasswordChanged`. The existing redacted failure notification
remains unchanged. Storage and transaction faults are not field errors. `resetPassword()` is unchanged.

### Other refusals and conflicts

Activation compare-and-replace loss uses `StateConflict`. Password change/reset and email confirmation retain their
existing generic refusal for expected authority loss. Refresh's benign bounded race remains `RefreshResult::conflict()`
with no tokens or revocation; terminal replay commits the actual family revocation before throwing
`AuthenticationRequired` outside the transaction. Neither a thrown fault nor a dispatch acknowledgement proves rollback.

`RevokeSession` remains a secret-free, successful-void Command on the configured Common bus. Its handler maps intended
absent/unusable targets to `ResourceNotFound`, current-session management refusal to `RuleViolation`, the authorization
port's declared denial to `PermissionDenied`, absent administrative reason to `InvalidInput` and CAS loss to
`StateConflict`. Unknown authorization failures propagate unchanged. Own-session management and consumer-authorized
cross-user management retain their existing scopes; supplied actor/current/target IDs do not authenticate or grant access.
Consumers protect the entry point and bind each identity to the actual authenticated caller.

Repository results must match the requested User ID/canonical email, grant owner/purpose, current/used credential and
session target. Wrong identities or broken promises are internal `LogicException`/native faults, never 401/404/409.
Email confirmation also checks the exact current reservation generation through the Domain's `matchesReservation()`.
Token issuance checks matching usable session ownership, authentication version and credential before encoding.
The session helper validates the complete active-session list (membership, usability and uniqueness) before mutation;
retries preserve immutable family correlation and monotonic revision, with at most three replacements. Disappearance
or exhausted contention during revocation is `StateConflict`. Helpers neither open nested transactions nor audit or
publish independent success facts; enclosing use cases retain rollback/uncertainty and adopted audit ownership.

Use the Common Application categories above for generic refusals; there is no facade, alias or legacy failure mode.
`CurrentPasswordMismatch` is a public User exception and does not inherit `AuthenticationRequired`. Domain
exceptions do not inherit Application exceptions. The package uses [Fight Common `^2.0.0`](common-v2.md) for
these categories and the password, token and Unit of Work contracts. Known callback tuples, timestamps, session IDs
and refresh-result/refusal unions use matching local annotations. Every callback branch agrees, and no external
result is narrowed by such an assertion.

Common's opt-in safe HTTP composition produces generic 401/400/403/404/409/422 responses for the deliberate categories
and 500 for internal faults. Use its public projection/constants, never dependency messages, codes, causes or traces.
The real session Command routing tests exercise execute and serialized dispatch through that composition. This does
not select an endpoint, JWT profile, response transport, MCP/OAuth mapping or consumer persistence implementation.
No new permission, Common/consumer edit or production qualification is implied.

Nonvisual before/after evidence uses real direct capability calls, persisted User/grant/session/audit outcomes,
redacted facts and deterministic competing writers, not delegation mocks or screenshots. Mirrored
`UserAuthenticationTest`, `PasswordManagementTest`, `SessionLifecycleTest` and `EmailChangeConfirmationTest` retain
the prior behavioral cases; recovery lifecycle/concurrency/outcome and registration journeys compose the new owners.
Controlled package repositories and restart models do not qualify real consumer SQL isolation, crypto, shared
connections, process restarts, transport security or deployment. Independent Review and behavioral QA remain required.
