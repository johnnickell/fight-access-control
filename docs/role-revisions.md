# Role caller revisions

Caller revisions for rename and remove first shipped in [v0.8.0](release-0.8.0.md). The requirement for
Permission grant and revoke is part of the [v0.12.0 candidate](release-0.12.0.md), not the v0.11 line.
Role revisions identify state, not authority. Consumers continue to protect
all HTTP, CLI, worker and direct command-bus entry points, including no-ops, and own actor provenance, target/tenant
scope, last-admin policy, destructive confirmation, response mapping and safe logs under
[ADR 0010](../planning/adr/0010-permission-eligibility-and-caller-authorization.md).

## Displayed state through dispatch

Both `GetRoleById` and `ListRoles` return `RoleView` with required `revision` and typed `getRevision(): RoleRevision`.
Keep that exact value with the Role state displayed for editing or removal confirmation. `RenameCustomRole` now
requires `(actorId, roleId, name, expectedRevision)`; `RemoveCustomRole` requires
`(actorId, roleId, expectedRevision)`. `GrantPermissionToCustomRole` and `RevokePermissionFromCustomRole` now
require `(actorId, roleId, permissionId, expectedRevision)`, a breaking change. All four Commands expose the typed
`getExpectedRevision()` and require the canonical `expected_revision` string. Parse it with
`RoleRevision::fromString()`, never derive it from a later storage read.
Missing, non-string and malformed values reject without fallback.

A canonical revision looks like `11111111-1111-4111-8111-111111111111:1`: a lowercase random UUID-v4 incarnation,
a colon and an unpadded decimal sequence from **1 through 999999999**. Treat it as one opaque, case-sensitive string
in transports/UI. OpenAPI `Fight.AccessControl.RoleRevision` describes the same grammar and bounds; the Role View,
rename, removal, grant and revoke components reference it. Collection and optional JSend success composition
remain unchanged. The package supplies no endpoint, transport status or error envelope for these commands.

A matching token permits only an otherwise legal operation. Missing Roles, managed/reserved identities, colliding
names, invalid membership and live references still reject. A stale token fails with Common Application
`PreconditionFailed`, even for a same-name rename, an already-held grant or an already-absent revocation. Direct
Domain revision checks retain `RoleConflictException` (a `CustomRoleException`). A lost final state or reference
fence raises Application `StateConflict`; the preliminary comparison does not replace final atomic admission. See
[Role and User membership contracts](role-membership-contracts.md) for deliberate failures versus internal faults.
On a failed expectation, refresh the Role, display the new state and obtain fresh confirmation. **Never silently
substitute a newer token or automatically retry stale intent.** A token is neither a credential nor permission.

A valid same-name rename validates/fences the complete current snapshot without writing, changing timestamps or
revision, or publishing success. A grant or revocation that matches the caller's revision but does not change
membership also writes nothing and publishes no success. It retains the required Permission checks and non-writing
complete Role-state fence through transaction completion. Every real custom rename or Permission grant/revoke
advances exactly once. Managed creation/reconciliation/removal uses the same incarnation
and revision rules. Unchanged managed definitions retain their state; the existing policy-level reconciliation
notification semantics are unchanged. Reads and User Role assignments do not advance Role state.

## Exact synchronous Role Permission outcomes

If an HTTP caller needs this request's exact resulting revision, the host must qualify its actual read projection,
synchronous Command bus and transaction wiring before using this rule:

1. After admitting the caller for the operation and target, use `GetRoleById` for the exact Role. Use one coherent
   `RoleView` with the Permission membership and revision from the same state. Require its revision to equal the
   caller's token. A mismatched or incoherent view cannot establish this request's outcome. Do not substitute a
   newer token or combine membership and revision from separate reads.
2. Use that membership to tell whether the grant or revocation would change it. Dispatch the Command with the
   caller's token, including an apparent no-op: only the handler performs the final checks and fences.
3. Only after confirmed synchronous success, return the original token for a no-op or `RoleRevision::next()`
   applied to the original token for a change. Do not read the Role again after dispatch to build the response.
   A competing writer can advance the Role after this commit without changing this request's result.

Do not report success on a throw, uncertain commit or queue acceptance. Commit acknowledgement or post-commit
publication can fail even if the mutation persisted. Reconcile separately under current authorization; a later
read is current state, not this request's exact committed result. The package still supplies a void Command bus
contract, not an HTTP endpoint, response shape or new result API.

## Serialized input types (Unreleased)

Role Commands, Events and identity Queries require string identities/names; Event timestamps must be nonempty
strings rather than values coerced to strings or an implicit current time. Rename, remove, grant and revoke all
parse the required revision through `RoleRevision`, with its existing typed rejection. `ListRoles` and
`ListPermissions` require integer bounds and a string-field/string-direction ordering map when decoded; this does
not change the existing Pagination object's bounds/normalization semantics.
Role names must match their complete canonical spelling, without a trailing newline.

Typed membership constructors still take `list<PermissionId>`; returned memberships are independent lists, preserving
set deduplication and order. Principal snapshot constructors deliberately accept dynamic arrays, validate every
entry, and expose typed deduplicated lists. These snapshots remain request facts, never continuing authority.
Update malformed producers directly; no coercion/legacy mode or new grant is supplied. See the focused
[type-contract fixtures](type-contracts.md) for native/static proof and its limits.

## Persistence and all-writer fences

Creation factories `Role::define()` and `defineManaged()` establish a fresh random incarnation at sequence one.
Persist the full token alongside ID, canonical name, ownership, Permission set and complete timestamps. Hydrate through
`Role::reconstitute(id, name, permissionIds, managed, createdAt, updatedAt, revision)`, constructing the required
`RoleRevision` from its stored value. An equivalent adapter subclass uses the required protected constructor value.
Never call a creation factory, generate an incarnation, infer a sequence from timestamps, or default missing state
while hydrating. Same-clock edits and name/membership ABA must retain their advancing sequence. Recreation of the
same Role ID starts a **new** random incarnation; never reuse a retired incarnation. Sequence exhaustion rejects a
real change before persistence, without partial state or wraparound. No-ops and otherwise legal removal remain
possible at the maximum; do not reset or replace the incarnation to continue editing an exhausted Role.

Every adapter implements the current mandatory `RoleRepository::validateCurrent(expectedRole)` as a non-writing,
complete-state atomic validation held through transaction completion. `replace(expected, replacement)` and
`remove(expected)` still compare the complete predecessor, now including incarnation/revision, not PHP object
identity, collection iterator internals, an ORM snapshot or `updated_at` alone. `Role::hasSameState()` compares the
complete persisted business state by value; it is useful for adapters but grants no fence by itself.
Replacement preserves ID, ownership, creation time and incarnation,
and advances sequence exactly once for a real name/membership change. A no-op must not become a storage write.
Do not allow direct repository paths to reset or skip revisions.

Use the same actual connection/Unit of Work and consistent lock order across custom creation/rename/removal,
Permission grant/revoke, managed creation/reconciliation/removal, Permission tier/reference changes and User reference
admission. Name uniqueness and reserved Super Admin identity remain authoritative. Hold identity/name, tier and
reference fences until commit or rollback, including non-writing same-name admission. Removal must reject references
created by pending registration as well as other User assignments. `UserRepository::addWithRoleAssignments()` compares
complete resolved Roles **including revision**, so even an otherwise identical revision-only mismatch rolls back
registration's pending User, assignments, grant/delivery and required audit. A prior query or startup check supplies
neither reservation nor transaction admission.

## Optional lifecycle audit (Unreleased)

`CreateCustomRoleHandler`, `RenameCustomRoleHandler` and `RemoveCustomRoleHandler` accept an optional last
`?AuditEvidenceRepository $auditEvidenceRepository = null`. Existing positional and named arguments keep their
meaning; omitted or explicit null deliberately disables durable evidence. The required `UserId` actor remains
required and is attribution, not administrative authority. No Command or Event wire fields change.

Inject the upgraded audit repository alongside ordinary `TransactionalUnitOfWork`, not an Event-inspecting
transaction decorator. Before retiring a consumer workaround, qualify the general typed Role mapping, all three
handlers on the real shared connection, reference-admission races, rollback and uncertain commit, restart and
publication failure. Keep entry policy, displayed-token reconfirmation and evidence access/retention intact.
Consumer adoption and schema or deployment changes require separate authority. For example, using consumer-owned
adapters on one actual connection:

```php
$create = new CreateCustomRoleHandler($roleRepository, $clock, $unitOfWork, $eventDispatcher, $auditEvidenceRepository);
$rename = new RenameCustomRoleHandler($roleRepository, $clock, $unitOfWork, $eventDispatcher, $auditEvidenceRepository);
$remove = new RemoveCustomRoleHandler(
    $roleRepository,
    $userRepository,
    $clock,
    $unitOfWork,
    $eventDispatcher,
    $auditEvidenceRepository
);
```

Each handler explicitly adds `AuditEvidence::record()` after authoritative persistence and before commit, using
`ROLE_CREATED`, `ROLE_RENAMED` or `ROLE_REMOVED`. `AuditRoleRevisions` stores the complete incarnation/revision:
creation has null before-state, rename has actual before/after, and removal has null after-state. The evidence
uses the existing trusted outcome Clock sample, direct actor, typed Role subject and incoming MessageId, plus a
fresh evidence identity. Names, entity snapshots and raw messages are not captured. Correlation is not deduplication;
evidence is not automatically authorized public or log output. Validated same-name rename adds no evidence and
still performs its non-writing current-state fence without sampling a new outcome time.

Enabled audit failure rolls back staged Role/evidence together; concurrent loss creates no losing mutation record.
An uncertain commit can have committed both or neither: inspect authoritative state, never infer rollback from the
exception or replay stale intent. Ordinary post-commit publisher/subscriber failure still throws while both persist;
notification failure cannot replace the primary fault. No rejected-attempt store or new replay/outbox is supplied.

Consumers must update mappings for the [current evidence contract](audit-evidence.md), preserve actor/subject kinds,
and qualify Role, User references, audit and UoW on the **same actual connection and enclosing transaction**.
An active-transaction flag alone is insufficient. Package modeled transaction tests do not qualify production
schema, isolation, locks, restart or bootstrap, and do not authorize removing consumer workarounds. Other audit
families and cross-family adoption remain separately owned.

## Outcomes and verification

Purpose-specific success events follow confirmed commit only. Pre-commit conflict/persistence failure rolls back;
post-commit publication failure still throws with committed state retained. Coarse failure notification is best
effort and cannot replace the primary throwable. Reconcile lost/uncertain outcomes from authoritative state under
current authorization, not from the thrown exception alone. Role operations do not inherit the Agent issuance
warning-return exception. See the consolidated [operation-outcome guide](operation-outcomes.md).

Consumer-bindable `tests/Application/AccessControl/Role/Repository/RoleRevisionConformance.php` provides unchanged
assertions through four protected hooks:

- `repository()`: isolated current Role persistence on the binding's actual connection.
- `permission()`: persist an authoritative `ADMIN_SAFE` Permission on that composition and return its ID.
- `transaction(callable)`: commit successful operations; roll back and rethrow failures on the shared Unit of Work.
- `restart(repository)`: reopen persisted state and reconstruct all values without reissuing/resetting authority;
  rebind subsequent transactions to the reopened connection.

It checks hydrated complete-state CAS, revision-only name/membership ABA, same-ID recreation, stale removal/validation
and transaction rollback. The package binding uses fresh modeled state/Unit of Work and validated reconstitution;
it is not a database/process test. Owning handler suites add stale/fresh/no-op intent, post-read CAS loss, held
no-op fences, membership/policy writers, registration both-winner schedules, safe notifications, uncertain commits
and publication failures. Generated-schema tests run in the default gate.

Consumers must independently qualify their actual row mapping, database isolation/locks, every writer and both
concurrent winner orders (including registration/reference admission versus rename/removal), rollback, uncertain
commit and physical restart. Also qualify exact displayed-token propagation, refresh/reconfirmation, all entry-point
permissions and response/log sanitation. Package tests do not prove those consumer obligations or authorize adoption,
schema deployment, release or production deployment. These breaking pre-v1 API/persistence changes have no historical
reader, default, migration or backfill path under [ADR 0011](../planning/adr/0011-pre-v1-current-contract-only.md).
