# Integrating the current Agent credential contract

This describes the **checked-out current contract**, including the unreleased operation ownership changes and
TASK-00182's breaking void-Command/outcome-Query conversion over v0.5.0, not a release receipt, consumer qualification
or deployment permission.
Use the [tagged docs](../README.md#release-and-installation) for an installed release. [ADR 0011](../planning/adr/0011-pre-v1-current-contract-only.md) permits only the current
API and persisted model: no legacy Agent adoption, historical reader, conversion/backfill or old-signature stub.
Do not interpret this guide as permission to reset data.

## Planned starter restore and fresh issuance

The [starter API baseline](../planning/starter-api-and-adapters.md#api-route-decisions) separates restoring a soft-deleted
Agent account from issuing fresh credential authority. Restoring keeps the `AgentId` without reviving old authentication
material. Fresh issuance requires separate authorization and a new operation ID, then uses the existing delivery and status
workflow. This is planned account lifecycle composition, not a new mode of `RotateAgentCredential`, which requires an
active predecessor. It is distinct from the storage restoration safety rules in this guide.

## Integration order and ownership

1. **Qualify one current composition before enablement.** Consumers own persistence/schema, authenticated context,
   authorization policy, keys, protected sinks, scheduling, storage admission and deployment tools. Package Domain
   owns transitions; Application services own transactions and recovery coordination. There is no production persistence Adapter,
   consumer Permission catalog, enrollment service or broker here. Run the [consumer checks](#restoration-and-consumer-evidence-handoff)
   against the exact package and adapters you will deploy.
2. **Inventory and fence every writer.** Repositories, audit and transactional authorization share the package-owned
   `TransactionalUnitOfWork` connection. It must reject nested transactions, roll back callback failures, never
   silently retry a callback and return only after confirmed commit. Every direct repository, worker, CLI and
   administrative writer participates; an HTTP allow or startup check is insufficient. Inventory caller/delegation,
   Permission/Role/User policy, destination/slot, lifecycle, key-reference and cohort writers using the
   [complete fence inventory](agent-operation-cohorts.md#fence-and-public-path-inventory). Acquire the cohort fence
   before subordinate authority/Agent/operation/slot/key fences and hold it through commit/rollback.
3. **Validate persisted contract and trusted readiness.** Both repositories implement
   `getOperationContract(): AgentOperationContract`. Its required arguments are `storageVersion = 1`,
   `canonicalVersion = 2`, `destinationVersion = 1`, positive monotonic `generation`, actually qualified
   `capabilities`, and explicit nullable `reconciledGeneration`. These are validated observations, not constructor
   defaults to fabricate absent storage. The witness must attest the exact active storage incarnation and reconciled
   history from outside the restorable dataset. Missing/mismatched evidence denies unsafe effects. Equal generations
   do not prove shared connections. The [cohort contract](agent-operation-cohorts.md) defines capability qualification;
   the [restoration contract](agent-restoration-safety.md) defines witness provenance. Consumers must exclude unsupported
   or unchecked writers at storage/trusted admission, including restarted binaries. This is not mixed-version support.
4. **Prepare keys and the fixed sink.** Independently encrypted authentication envelopes and delivery copies have
   different lifetimes. Authenticate every field of `AgentIssuance::toArray()` as delivery associated data.
   Never use authentication encryption as a delivery fallback. Qualify actual key access, authenticated decryption,
   rewrapping and key-version write/reference fences. The sink must support immutable exact-tuple staging, globally
   unique delivery-ID idempotency, verified opaque receipts, permanent deduplication tombstones and nondecreasing
   stable-slot order. A generic secret-store put or echoed receipt is insufficient. Check actual participants, not
   merely interface names or an asserted capability list.
5. **Enable bounded scheduled recovery.** Authenticate the worker as itself with explicit current delegation to
   original scopes/destinations. Schedule `AgentDeliveryRecoveryService::recover(scope, destination)` and use
   `nextRunAt()` for the next pass, including after a failed pass. It selects once and calls actual delivery at most
   once per selected item; it neither sleeps nor schedules itself. Events may accelerate dispatch but cannot replace
   scheduled discovery. Selection excludes obsolete slot reservations **before** limiting, across all scopes and
   binding revisions. Maintenance uses separate keyset pages including obsolete copies. Do not copy lifecycle policy
   into a consumer queue or create an unbounded refill loop.
6. **Enable activation/use only after their own qualification.** A claim reserves work, not permission to decrypt.
   A confirmed admission transaction permits a bounded fixed-sink invocation outside every database transaction.
   A separate current-authority transaction acknowledges the exact receipt. Already-admitted late bytes may remain
   inert; no database rollback recalls them. Consumer activation needs confirmed exact delivery and fresh fenced
   enrollment authority. Every later broker/use request checks current exact credential/destination and use authority
   again. Neither authentication, issuance, a receipt nor a once-valid activation allow grants continuing launch access.

Unsupported composition remains unavailable. Routine operation/recovery uses finite defaults without extra human
approval or mandatory manual settings; exceptional reconciliation still needs the consumer's operational authority.
Initial readiness requires affirmative external-effect inventory, not assuming empty local storage means no history.

## Public composition map

Types below are the current PHP contracts, not suggested wrappers. Under `Application\AccessControl\Agent`,
`CommandHandler` owns provision/rotation coordination; `Credential` retains secret-generation/authentication-cipher
ports and direct revocation. `Authentication` owns signed requests, principal resolution, nonce consumption and verification;
`Continuation` owns synchronized repeated-work admission and its scope/fence/handoff contracts. The internal
assignment coordinator lives in `PermissionAssignment`, not `CommandHandler`.
Under `Application\AccessControl\AgentCredentialOperation`, `Delivery` groups workers, recovery, cipher/decipher
and sink/receipt contracts; `Maintenance` owns rewrapping/cleanup and its separate authority. Operation query
handlers and `AgentOperationAuthorization` share that aggregate's Application home. No forwarding facade or alias
is supplied. Agent and operation repositories, requests and policies stay with their actual Domain aggregate.
`Clock` belongs to Application Timing,
`TransactionalUnitOfWork` and `EventDispatcher` to Fight Common. Use the linked guides for full signatures and message
round trips. Register each serializable message with its actual handler in the configured Common routers. Command
dispatch returns void and QueryBus returns mixed; validate dynamic results where they cross a trust boundary. Common
message envelopes preserve identity, time, payload and metadata through round trips. Envelope IDs and metadata do
not replace the original operation key or authorize execution. Allowlist types at the consumer wire boundary;
secret-bearing work remains synchronous.

| Use case / public entry | Injected composition and outcome |
| --- | --- |
| [Provision](agent-provisioning-operations.md): `ProvisionAgent` / `ProvisionAgentHandler` | Registered void Common Command dispatch; Agent/operation repositories, optional last nullable audit repository, `AgentOperationAuthorization`, generator, authentication/delivery ciphers, Clock, UoW, EventDispatcher, optional limits. Independent authorized `GetAgentOperation` Query supplies original issuance/dispositions. |
| [Rotate](agent-rotation-operations.md): `RotateAgentCredential` / `RotateAgentCredentialHandler` | Same capabilities and void dispatch; mandatory `authorizeRotation()` fences current scope, original target and destination. Atomic predecessor cancellation/successor/enabled audit; original outcomes come only from independent authorized Query dispatch. |
| [Rename](agent-name-updates.md): `UpdateAgentHandler` / `UpdateAgent` | Agent repository with mandatory name-only `rename(id, name, now)`, Clock, UoW, EventDispatcher. The clock callback is sampled after writer admission; the repository returns exact persisted time or null for a validated no-op. Typed User/Agent initiator is provenance, not authorization. Current ACTIVE/operation/cohort fences include no-ops; no issuance/cancellation. Void synchronous dispatch; input-derived `{agent_id, name}` acknowledgement only on success. |
| [Revoke](agent-credential-retirement.md): `AgentCredentialLifecycleService::revoke(actorId, agentId)` | Agent repository, Clock, UoW, EventDispatcher, optional last nullable audit repository. Omitted/null disables durable audit only. Consumers protect every entry point; the required typed actor ID is provenance only. Repository replacement atomically retires original delivery without key/sink access. |
| [Status](agent-operation-status.md): `GetAgentOperationHandler` | `AgentCredentialOperationReadRepository` and `AgentOperationAuthorization::authorizeRead()`, before lookup and again with original target before disclosure. No UoW, material access, audit, event or new-work capacity. Safe `AgentOperationView`. |
| [Deliver](agent-credential-delivery.md): `AgentCredentialDeliveryService::deliver(key, destination, deliveryId)` | Agent/operation repositories, scope and `AgentDeliveryAuthorization`, `AgentDeliveryDecipher`, `AgentCredentialSink`, Clock, UoW, optional `AgentDeliveryPolicy`, optional last nullable `AuditEvidenceRepository`. Enabled meaningful outcomes share their actual transaction and retained originating provenance. Safe `AgentDeliveryResult`; claim, admission and outcome are separate transactions. Optional `AgentCredentialReceiptLookup` avoids unnecessary materialization. |
| [Discover/recover](agent-delivery-recovery.md): `ListDueAgentDeliveriesHandler`, `AgentDeliveryRecoveryService` | Query: `AgentCredentialOperationReadRepository`, delivery authorization and Clock. Scheduler: configured Common QueryBus with that handler, actual delivery service, Clock, optional `AgentDeliverySchedule`. No duplicate audit writer/transaction. Selection is read-only and never grants admission. |
| [Maintain](agent-delivery-maintenance.md): `AgentDeliveryMaintenanceService::rewrap/expire/cleanup` | Operation repository, `AgentMaintenanceAuthorization`, `AgentDeliveryRewrapper`, `AgentCredentialCleanup`, Clock, UoW, optional `AgentMaintenancePolicy`, optional last nullable audit repository. Original key/destination/delivery ID, target key version for rewrap, and optional direct typed User/Agent/System provenance (required for enabled meaningful mutation/effect admission). Safe `AgentMaintenanceResult`. Rewrap is inside a bounded fenced transaction; cleanup invocation is outside transactions between admission and acknowledgement. |
| [Maintenance reads](agent-delivery-maintenance.md): `ListAgentDeliveryMaintenanceHandler`, `CountAgentDeliveryKeyReferencesHandler` | `AgentCredentialOperationReadRepository`, maintenance authorization and Clock. Secret-free keyset pages and global diagnostic reference counts; no material/claim/commit/events. Zero is not permission to destroy keys. |

### Typed audit provenance (Unreleased, in progress)

The [shared replacement](audit-evidence.md) changes `AgentOperationAuthorization::authorize()` and
`authorizeRotation()` to return explicitly established nullable `UserId|AgentId|SystemId|AnonymousId` originating
provenance. Keep actual invoker/delegation/scope/target/destination authorization independently fenced; do not parse
its caller labels into UUIDs or grant authority from an audit ID. New audited issuance refuses null before mutation.
Original-key resolution has no new audit-only actor requirement and creates no duplicate evidence. Revocation
requires a direct typed actor. Both issuers now use optional last nullable audit storage and retain nullable typed
origin on the operation independently of evidence. Persist and hydrate its kind/UUID through every copy, retirement,
expected-state comparison and tombstone; never replace it with a retrying worker. New issuance evidence includes
its actual operation revision and existing issuedAt. See [current optional composition](agent-provisioning-operations.md#optional-atomic-issuance-audit-unreleased).
Delivery now consumes retained origin in its optional actual outcome transaction, including claim-path expiry and
exhaustion; scheduler polling/no-change does not add evidence. See
[delivery composition](agent-credential-delivery.md#optional-atomic-delivery-audit-unreleased).
Maintenance evidence insertion remains separately owned. Update current consumer mappings/constructors
directly and qualify the actual shared connection; no compatibility reader, backfill or consumer qualification is supplied.

## Operation ownership and read/write composition (Unreleased)

`Domain\AccessControl\AgentCredentialOperation` is a distinct aggregate inside AccessControl, not a new bounded
context. The root, `AgentCredentialOperationRepository`, keys/identities, canonical requests, original `AgentIssuance`,
destination/material/disposition values and cohort evidence live there. `Delivery` owns attempts, authority epochs,
claims, receipts and finite delivery/scheduling policy; `Maintenance` owns key-version and maintenance policy/work.
These are Domain invariants and values, not Application services merely because some values are immutable.
`Query` contains the secret-free messages and `AgentOperationView`; `Exception` contains operation/delivery failures.
The View owns `fromOperation()` mapping of already-loaded snapshots. The aggregate exposes recorded dispositions,
not `getStatus()` or public projection construction. Real read adapters project metadata directly without loading
material-bearing roots. Wire fields and OpenAPI component names/registration shapes are unchanged.

Application `Delivery`/`Maintenance` own transaction/external-effect coordination, their inward mechanism ports and
safe invocation/results; QueryHandlers own authorization/disclosure coordination. `AgentOperationAuthorization`
is an Application current-invoker policy contract, not authority carried by a Domain request. Agent identity,
credential identity, name, authentication and lifecycle facts stay under Agent; provision/rotation Commands and
handlers plus direct revocation stay with that owner because they create/replace Agent authority atomically with
operation state.

Before this change every status/scheduler/maintenance reader required the material-bearing `AgentCredentialOperationRepository`.
Now the independent `AgentCredentialOperationReadRepository` exposes only `getStatusByKey`, `listDueDeliveries`,
`listMaintenance`, `countDeliveryKeyReferences` and the read-only cohort observation `getOperationContract`.
It does not extend the write repository. Both work reads return `AgentDeliveryWorkView` from one coherent metadata
snapshot: safe original status, copy presence, next due time, pinned retention, cleanup acknowledgement and current
slot reservation. Due work requires the exact original reservation across scopes and binding revisions; maintenance
includes obsolete reservations. The handlers return only safe status Views. Reject broken or oversized batches
without normalization or partial disclosure; absence and empty results still require current authorization.
Unexpected result faults are safe internal failures; deliberate operation classifications
and destination concealment remain distinct. `AgentCredentialOperationRepository` separately retains `getByKey`, `add`,
`reserveDestinationWrite`, `replaceDelivery`, `replaceMaintenance`, `retireCredential` and mandatory cohort fencing;
it does not inherit read obligations. Neither is a UoW. One consumer adapter may implement both without forwarding
adapters or a second connection. For example, inject that adapter as follows (existing authorization/clock omitted
only from this comparison):

```php
$status = new GetAgentOperationHandler(
    operationReadRepository: $persistence,
    operationAuthorization: $operationAuthorization
);
$due = new ListDueAgentDeliveriesHandler(
    operationReadRepository: $persistence,
    deliveryAuthorization: $deliveryAuthorization,
    clock: $clock
);
```

Neither caller must implement/load a root, reserve a destination, replace a claim or commit. Provisioning/rotation,
delivery and maintenance writers instead receive `operationRepository: $persistence` plus their separate existing
UoW and authorization ports. The consumer-bindable `IssuanceRecoveryPorts` likewise has separate write and read
arguments; a single adapter can satisfy both. See `OperationReadBoundaryTest` for all four handlers using an
implementation with no write/material API, alongside the existing denial, bounded-selection and recovery tests.

`AgentOperationContract` remains Domain generation/authority evidence. Actual participant qualification, trusted
storage-incarnation verification and connection/lock mechanisms remain consumer composition/repository concerns,
not a new entity readiness flag, optional preflight or qualification facade. Every direct writer still enforces the
cohort independently through commit/rollback; safe status remains readable without admitting unsafe restored writes.
Agent replacement still invokes operation retirement on the same transaction before persisting its successor/audit.
No coupled capability is reduced to generic get/mutate/save, and no eventual consistency is introduced.

For synchronous composition with [Common `^2.0.0`](common-v2.md), register actual handler instances (constructed from the
capabilities above). Other transports retain the same message/void handler contract and consumer-owned execution
authentication; this example does not mandate synchronous execution:

```php
use Fight\AccessControl\Application\AccessControl\Agent\CommandHandler\ProvisionAgentHandler;
use Fight\AccessControl\Application\AccessControl\Agent\CommandHandler\RotateAgentCredentialHandler;
use Fight\AccessControl\Application\AccessControl\AgentCredentialOperation\QueryHandler\GetAgentOperationHandler;
use Fight\Common\Adapter\Messaging\Command\Sync\Routing\InMemoryCommandRouter;
use Fight\Common\Adapter\Messaging\Command\Sync\RoutingCommandBus;
use Fight\Common\Adapter\Messaging\Query\Routing\InMemoryQueryRouter;
use Fight\Common\Adapter\Messaging\Query\RoutingQueryBus;

$commandRouter = new InMemoryCommandRouter();
$commandRouter->registerHandler(ProvisionAgentHandler::commandRegistration(), $provisionAgentHandler);
$commandRouter->registerHandler(RotateAgentCredentialHandler::commandRegistration(), $rotateAgentCredentialHandler);
$commandBus = new RoutingCommandBus($commandRouter);
$queryRouter = new InMemoryQueryRouter();
$queryRouter->registerHandler(GetAgentOperationHandler::queryRegistration(), $getAgentOperationHandler);
$queryBus = new RoutingQueryBus($queryRouter);
```

Repositories persist the complete current operation: canonical request/marker, original issuance and dispositions,
state revision, protected copy/key version, pinned policy, attempt token/fence/lease/admission, retry/failure history,
receipt and `sinkCleaned`. Hydration supplies recorded state, not defaults that reset completed work. Scoped keys and
global delivery IDs are unique. Agent credential revision starts at **0**; destination revisions/write order and
Permission-assignment revisions are positive. [Validated Agent hydration](agent-current-contract.md) never generates
issuance. Every lifecycle replacement validates the exact successor and original-operation correlation, including
non-HTTP/direct writes. No current path may bypass cancellation because an old recovery marker is absent.

The [name-only writer](agent-name-updates.md#name-only-persistence-and-concurrency) shares these Agent/cohort fences
with lifecycle and Permission writes. It loads current ACTIVE state rather than accepting a stale whole-Agent
successor, preserves exact operation correlation, and rejects missing/inactive authority even for no-ops. Protect
all generic `UpdateAgent` dispatch paths, including direct bus calls; the initiator is trusted provenance only.
No MCP tool or administrator route is provided by that handler.

Concrete sensitive parameters and UoW callbacks must be redacted; interface attributes are not inherited. Qualify
actual logging/exception adapters with argument capture enabled, following the
[retirement trace contract](agent-credential-retirement.md#composition-and-atomic-cancellation). Never log provider
throwables, ciphertext, invocation bytes, key paths or claim tokens. PHP does not promise physical memory erasure.

## Retained keys and outcome handling

Persist the original key **and request before dispatching** provision/rotation Commands. Derive scope from trusted authenticated
context and destination from server registration, never a caller URL/path. Same-key resolution requires fresh
current authority, retains the original rotation predecessor and does not repeat generation, mutation, audit or
issuance publication. A genuinely new rotation is a separately authorized operation, not an automatic retry fallback.

Retain exact request and issuance through completion, supersession, revocation, expiry and cleanup. Unsupported markers (including 1) reject without a reader,
rewrite, conversion or new key. Material expiry never expires deduplication: permanent operation/sink tombstones and
slot order survive. Safe status absence is indeterminate, not proof of rollback or permission to issue another key.

| Observation | Required response |
| --- | --- |
| Pre-commit issuance failure | Sanitized rejection; atomic rollback. Keep original key/request for an authorized retry, not guessed committed success. |
| Issuance callback completed but commit did not confirm | Safe `AgentOperationUncertainException` on the execution channel. Recompose if UoW closed and retry the original key/request; status confirms stored issuance or remains indeterminate. Delivery/maintenance retain their own result policy. |
| Confirmed new provision/rotation; publisher throws (even both publishers) | Complete void handling after best-effort sanitized failure evidence. Queryable issuance and durable pending delivery survive; scheduler recovery needs neither event nor caller retry. No returned, stored or reconstructed warning. |
| Confirmed issuance only | Not delivery, enrollment activation or launch/use. No raw-secret result or general secret-read capability exists. |
| Receipt-confirmed delivery | Delivery copy removed; verify original exact receipt on recovery. Lost delivered material returns `RECONCILIATION_REQUIRED`, never envelope fallback or automatic rotation. |
| Revocation publication throws | Durable retirement remains; original publication fault still rethrows after attempted redacted failure publication. The amended D3 publication-containment exception applies **only** to replacement provision/rotation, not revocation, synchronous User capabilities or other handlers. |

Commands may run synchronously or asynchronously at any time, including serialized delay/restart/redelivery.
Dispatch acceptance is not execution/commit proof. Consumers independently authenticate the real invoker or delegated
worker and supply current authority at execution, without a live submitting transport or payload impersonation.
A pre-execution/absent status is indeterminate, not queue progress/rejection/rollback. Consumers own brokers, worker
exceptions and retries; an asynchronous submitter is not promised synchronous access to execution exceptions.

There is no outbox or automatic notification retry. Same-key Command retries publish no second success fact. Consumer
notification retry, if added, must retain the original fact identity and document duplicates. Receipt-aware recovery
can avoid repeat staging; without lookup it repeats original bytes/ID only after a fresh confirmed admission. Both
are at-least-once, not exactly-once disclosure. Recovered admission alone permits receipt reconciliation only.

## Canonical request and name

Persist marker **2** and the exact JSON returned by the request's no-argument `canonicalize()`, not only a digest.
The provision request binds the normalized name and destination ID/revision. Rotation binds the original Agent,
expected credential ID/revision and destination ID/revision. Preserve order, integer types and escaping; do not
re-encode stored bytes. Storage and destination use their own marker **1**; neither is the canonical request marker.

`AgentName::fromString()` is the shared provisioning and rename rule. It trims NUL and the fixed Unicode whitespace
set (U+0009–000D, U+0020, U+0085, U+00A0, U+1680, U+2000–200A, U+2028, U+2029, U+202F, U+205F, U+3000).
The result must be nonempty UTF-8 and at most 120 code points. It preserves case, internal whitespace, U+200B
and U+FEFF, with no Unicode normalization.

## Operation hydration and wire types

Persist and hydrate the complete original key/request/issuance, pinned policy, claim and authority epochs, deadlines,
receipt/retry/failure history, material references and cleanup evidence. Defaults are for new work, not stored-state
repair. Reject inconsistent snapshots or successors; do not reset fences, rewrite canonical data or recreate lost
material. Resolution checks original issuance correlation as well as canonical bytes. A delivered snapshot without
its receipt needs reconciliation, not a fresh delivery. `AgentIssuance::toArray()` is the exact cipher-associated
payload, including a timestamp with six fractional digits and a numeric offset. Owned Event decoders enforce the
declared scalar types and explicit RFC3339 instants. A confirmed operation View carries original issuance, marker
and recorded dispositions; an indeterminate View has null confirmation fields.

## Worker failures

Use the configured Common `QueryBus` for scheduling. Reject a malformed, out-of-scope, oversized or duplicate-ID
selection as a whole before delivery. An unavailable read is not an empty batch. Delivery and maintenance report
safe `UNAVAILABLE` for unexpected faults, and `INDETERMINATE` only when their own callback completed but commit
was not confirmed. Preserve the primary callback failure. Interpret denial, contention, key loss and provider
failure only at the port that owns that classification; time sampling and invalid return values do not supply
provider intent. When a sink or cleanup response is lost, reconcile the original tuple and reauthorize any retry.
An authoritative false verification of a recorded receipt requires reconciliation, never restaging. Revocation
reports deliberate absence or conflict separately and preserves retirement if post-commit publication throws.

## Finite defaults and validated overrides

These values come from current `AgentOperationLimits`, `AgentDeliveryPolicy`, `AgentDeliverySchedule` and
`AgentMaintenancePolicy`, not illustrative configuration. All bounds are inclusive; invalid constructor combinations
reject with `INVALID_REQUEST` rather than disabling limits. Omit overrides to use defaults. Durations use elapsed
seconds even when local clocks change, and deadlines preserve fractional seconds.

| Setting | Default | Valid override / relationship |
| --- | --- | --- |
| New provisioning raw name bytes | 512 | 128–4096; request ingress always at most 4096 bytes, normalized name nonempty UTF-8 and at most 120 code points |
| Pending copies per originating scope | 100 | 1–10000 |
| Pending copies repository-wide | 10000 | 1–1000000 and at least per-scope limit |
| Delivery lease | 60 seconds | 1–3600 |
| Admission duration | 15 seconds | 1 through lease |
| Retry delay | 30 seconds | 1 through retention |
| Original delivery retention | 86400 seconds | At least lease, at most 604800 |
| Attempts | 100 | 1–1000 |
| Discovery/recovery batch | 50 | 1–100, one selection/pass; current exact slot reservation may yield fewer |
| Poll interval | 30 seconds | 1–3600; consumer schedules, service does not sleep |
| Maintenance page | 50 | 1–100; consumer processes one page/pass and retains exclusive delivery-ID cursor |
| Inert-entry cleanup grace | 86400 seconds | 1–604800 after original delivery retention, and only eligible terminal state |

Examples actually exercised in conformance: delivery `(10, 3, 4, 20, 2)`, schedule `(1, 90)`, maintenance `(1, 5)`;
zero/excess batch, admission longer than lease, retention shorter than lease, retry beyond retention and zero/excess
attempts reject.
First claim pins policy; rewrap before first claim pins the same default retention. Restart/new configuration cannot
extend an operation's lifetime. Admission uses the earliest policy/lease/authority/original-retention deadline;
retries wait for both lease and retry time. No override weakens immediate lifecycle cancellation.

Capacity gives **new work** retryable `CAPACITY` with rollback. Existing-key resolution precedes new-work limits;
status/discovery/delivery/maintenance do not consume new issuance capacity. Rotation counts after atomic predecessor
cancellation, but rolls it back if an unrelated full queue rejects the successor. Retired material frees pending-copy
capacity, never its retained key. Outage is unavailable/indeterminate, not empty work or zero key references.

Maintenance includes obsolete reservations excluded by delivery discovery. It preserves correlation, receipts and
high-water/tombstone evidence. Current delivered credentials are never cleanup-eligible. Closing key-version write
admission and an authoritative fenced recount are necessary but insufficient for physical key retirement: separately
account for in-flight uses, authentication envelopes, backups and all other consumers. Physical deletion has no
package command and cannot be promised during storage, scheduling or authorization outages.

## Restoration and consumer evidence handoff

Prefer forward repair. For controlled same-contract restoration, close independent admission **before** replacing
storage, quiesce all writers and drain/fence admitted calls. Preserve independent original operation/audit history,
receipts, tombstones, destination high-water and authority/key state. Reconcile exact bindings for the live storage
incarnation under exclusion; missing, uncertain or mismatched evidence means hold/unavailable, not guessed absence.
Advance generation and attest it only after verification, then requalify and resume narrowly. Never reset order or
reuse a generation to avoid stale-acknowledgement rejection. Full abort/resume requirements and mandatory real-tool
rehearsals are in [restoration safety](agent-restoration-safety.md#consumer-owned-stop-reconcile-and-resume-procedure).
The package cannot detect arbitrary physical rollback, authenticate an adapter's witness or stop a bypassing binary.

Before support, bind [issuance recovery](../tests/Application/AccessControl/Agent/Credential/IssuanceRecoveryConformance.php)
and [delivery lifecycle](../tests/Application/AccessControl/AgentCredentialOperation/Delivery/DeliveryLifecycleConformance.php)
to disposable instances of your real adapters, including delivery with and without receipt lookup as applicable.
Exercise concurrent writers, both uncertain-commit outcomes and real restart. Check actual key access and integrity,
sink ordering and deduplication, and fenced activation with lost acknowledgement. Prove actual use independently,
including denial of late, obsolete and revoked credentials. Rehearse controlled restore and test logging/tracing
with argument capture enabled. Record exact package/adapter/runtime identities, writer inventory, tool versions,
exits and independent persisted before/after observations. Keep credentials and diagnostics out of the evidence.
Package fixtures do not qualify these external boundaries.
