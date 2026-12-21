# Current Agent contract

This is the checked-out persistence and type contract. For an installed version, use the
[matching release and tagged guides](../README.md#release-and-installation). Under
[ADR 0011](../planning/adr/0011-pre-v1-current-contract-only.md), the package has one current API and persisted model,
with no legacy recovery marker, adoption transition, old-data conversion, backfill or cross-version rollback path.
That is not permission to reset consumer data.

## One authority model

Every Agent credential is correlated with its original retained credential operation. Use the
[composition map](agent-integration.md#public-composition-map) to wire issuance, rotation, revocation and status.
At the aggregate boundary, `rotateRecoverableCredential()` constructs a successor; it does not persist or authorize
issuance. There are no legacy rotation methods or rejection stubs.

There is no recoverable/non-recoverable flag, default, getter or View/schema field. Provisioning, name and Permission changes,
rotation, revocation and hydration all use the same model. Administrative `AgentView` contains Agent ID, name, state,
credential ID/revision, Permission-assignment revision and resolved Permissions. It grants no authority and exposes
no authentication envelope or delivery material. Original issuance, delivery and credential disposition remain
separate in the authorized operation status query.

## Hydration and write integrity

`Agent::reconstitute()` restores the complete current persisted authority: ID, name, lifecycle state, credential
ID/revision, encrypted authentication envelope, Permission IDs/assignment revision, creation and update timestamps.
It rejects negative credential revisions, nonpositive assignment revisions, empty envelopes, backdated updates and
non-list/duplicate Permission IDs. It neither generates credentials nor repairs unknown state. Never use `provision()`
to hydrate authority: that would reset revisions, terminal state and timestamps.

Consumer repositories must additionally validate exact persisted operation correlation, uniqueness and shared
transaction participation. Missing or ambiguous correlation is an error, never permission to infer issuance or skip
cancellation. Every lifecycle replacement, including direct repository calls, validates the exact Domain successor and
atomically cancels the predecessor operation under the shared credential/delivery/destination/authority fences.
Rotation commits the new operation, separate delivery material and audit in that transaction. Revocation retains the
original correlation and records retirement with audit. Permission changes preserve the credential tuple/correlation.
New `add()` is insertion only, never an upsert over existing or revoked authority.

[Name-only persistence](agent-name-updates.md#name-only-persistence-and-concurrency) shares the authority and
operation-correlation fences. Implement that separate writer; do not rename by replacing a whole Agent snapshot.

All writers validate the [cohort contract](agent-operation-cohorts.md) and hold its fence through commit. Repository
implementations redact sensitive Agent parameters and transaction callbacks as required by the
[retirement contract](agent-credential-retirement.md#composition-and-atomic-cancellation).

<a name="precise-identity-and-administration-types-unreleased"></a>

## Precise identity and administration types

Agent administration Commands, Queries and Events decode the current field types without scalar or array coercion.
Required identities/names must be strings, revisions must be integers, Permission IDs must be lists of UUID strings,
and initiator provenance must be a type-qualified object. `ListAgents` requires integer pagination bounds and a
string-to-string ordering map; Common retains pagination validation/normalization ownership. Missing/wrong-type
fields reject in Domain. Update current callers directly; no historical readers, aliases or migration are supplied.

`ReplaceAgentPermissions` and `AgentPermissionsReplaced` require positive assignment revisions and actual lists of
`PermissionId` values at construction as well as decoded input. `Agent::replacePermissions()` also validates every
member of its arbitrary iterable before string-key deduplication, including wrong-purpose identities with a valid
member's UUID. Invalid members reject with `AgentPermissionAssignmentException` before any successor or no-op is
returned; they are never coerced into Permission identities. Valid arrays/generators retain first-occurrence set
semantics, followed by the existing stale-revision, no-op and revision-exhaustion checks in that order.
`AgentView` requires nonnegative credential revision, positive assignment revision and a list of `PrincipalPermission`
snapshots. Its shape and the minimal profile shape remain secret-free; neither a View nor an authenticated principal's
snapshot authorizes a later action. Live Permission/cohort checks remain mandatory.

The four administration Events require explicit valid RFC3339 instants (numeric offset or `Z`, with up to six
fractional digits), not relative expressions, implicit timezones or calendar normalization. Their existing output
formats are unchanged: name-change time preserves six fractional digits; Permission Events retain second precision.
Typed `DateTimeImmutable` constructor inputs remain trusted instants, not strings to reinterpret.

Agent factories and immutable transitions return `static`, preserving an extending aggregate. Extenders must retain
the consistent protected constructor contract. Changed Permission membership at `PHP_INT_MAX` rejects with
`AgentPermissionAssignmentException` rather than overflowing into a float/TypeError; existing no-ops remain no-ops.
Repository nullable lookups and the lazy `Closure(): DateTimeImmutable` rename contract are unchanged, as are complete
predecessor checks, operation correlation, redaction, atomic audit and authoritative Permission/cohort fences.
Application-wide required-query absence and failure redesign remain outside this Domain slice.

Use the [type-contract gate](type-contracts.md) when changing PHP declaration or inference contracts.

## Application administration outcomes

[Administration contracts](agent-administration-contracts.md) specify deliberate Common Application
absence/input/rule/precondition/conflict outcomes, internal identity/snapshot faults, exact current Domain exception
subtypes and consumer adapter/catch obligations. Known local callback results retain native mixed UoW with matching
nullable-Event annotations. Entry authorization remains consumer-owned and distinct from ADMIN_SAFE membership
eligibility; current no-op, complete-set/revision/reference/cohort and commit/publication fences remain unchanged.

## Retained safety, not historical support

Use the [retained-operation contract](agent-integration.md#operation-hydration-and-wire-types) for storage and the
[retained-key rules](agent-integration.md#retained-keys-and-outcome-handling) for uncertainty and original outcomes.
Cipher/key identities, protocol versions and monotonic generations serve the current contract; they do not select
previous package contracts. Follow [restoration safety](agent-restoration-safety.md) before admitting any restored
storage; package tests do not qualify the real consumer adapters.
