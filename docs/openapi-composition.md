# OpenAPI composition

Fight AccessControl provides only reusable value schemas. It does not provide an
OpenAPI document, paths, routes, status codes, cookies, error envelopes, security
schemes, or a documentation UI. Install the suggested generator in the consuming
application, then scan this package's opt-in bootstrap with the consumer's own
anchors:

```php
require __DIR__.'/vendor/johnnickell/fight-access-control/openapi/bootstrap.php';
```

The component's stable `Fight.AccessControl.` name and validation shape are public package API even though scanning
is opt-in. Component keys need not match PHP class names. The non-autoloaded `openapi/` metadata/bootstrap belongs
to consumer generator composition, not Domain/Application or a package-owned document.

For a disposable local proof, create a consumer anchor containing `#[OA\OpenApi]`
and one consumer schema, require the bootstrap above, and scan both files:

```bash
vendor/bin/openapi --bootstrap consumer.php consumer.php vendor/johnnickell/fight-access-control/openapi -o openapi.json
```

In a development checkout of this package, run the generated-contract checks with:

```bash
./bin/phpunit --no-coverage tests/OpenApi
```

The default PHPUnit suite, normal CI, and `./bin/build` run these same integration tests. They compose the catalog
with test-only consumer roots, compare delivery schemas with owning enums and real serialized values, and check
required/nullable fields, formats, constraints and references. The retained authentication, Permission and collection
composition assertions also run here rather than only during release. No source-text or schema-count assertions are
used. The fixtures use OpenAPI 3.1; generation skips complete-document validation because these component-only
consumers deliberately define no paths. This is not qualification of a consumer's endpoints or generated clients.

For a release candidate, `./bin/release certify <version>` reuses `tests/OpenApi` for its separate composition log
and retains planning evidence from the fresh package build. It requires a clean checkout and a matching dated
`## [<version>] - YYYY-MM-DD` changelog heading. See the [release runbook](releasing.md#check-and-certify) for
what the certificate records. Certification does not merge, tag, push, or publish anything.

## Host document generation

The [starter baseline](../planning/starter-api-and-adapters.md#host-openapi-and-form-validation-artifacts) sets the target for host-owned CLI export and freshness checks. Include the whole host API, not just AccessControl components. Keep generated documents outside the public web root and serve the private OpenAPI document as raw JSON for Swagger, not as a JSend success body. Environment eligibility and `READ_SWAGGER` control access to the document; every documented operation still enforces its own authorization. This is not a package-supplied route or generator.

## Schema sources

Use the [shipped component definitions](../openapi) and their owning [PHP declarations](../src) for exact wire
shapes. Do not assume every PHP contract has a schema: synchronous secret inputs and internal persistence values
are not public messages. The default `PublicPayloadContractTest`
validates real canonical round trips and explicit safe consumer projections against generated OpenAPI 3.1 using
Opis JSON Schema 2020-12 (development-only). Validator defaults are disabled: a documented default cannot hide a
missing required canonical field. Invalid values exercise required/null branches, typed elements, references,
formats, enums/bounds and browser/portable separation. FeatureFlag retains independent native executable coverage.

The catalog uses canonical snake-case `toArray()` keys. UUID identifiers use
`uuid`; `*_at` values use `date-time`; paginated administrative results have `page`, `per_page`,
`total_pages`, `total_records`, and typed `records`.

### Optional User registration (v0.7.0)

`Fight.AccessControl.RegisterUser` describes exactly required UUID `user_id` and email `email`, with extra fields
rejected. It has no actor, Roles, password, credential or origin input. `Fight.AccessControl.UserRegistered` describes
required UUID `user_id` and `activation_delivery_id`, email `email` and fractional RFC3339 `issued_at`; it confirms pending
registration commit, not delivery or activation. Neither component creates an HTTP endpoint, response envelope, public
existence query or enablement gate. Consumers own admission, disclosure/abuse controls and response mapping. See
[registration composition](user-registration.md) for required Role-name configuration, repository fences and recovery.
`RegistrationComponentsTest` compares generated fields/formats with actual canonical message round trips in the default
suite. Existing activation/password-setting schemas remain unchanged; credentials never enter these registration DTOs.

### Agent name updates (v0.5.0)

`Fight.AccessControl.UpdateAgent` describes required `initiator`, UUID `agent_id` and raw `name`.
`Fight.AccessControl.AgentUpdateInitiator` describes required `type` (`user` or `agent`) and UUID `id`; provenance
is not authorization. `AgentName` owns the same fixed Unicode-edge-plus-NUL trim and nonempty UTF-8/120-code-point
rule for provisioning and rename, so the raw-string schema introduces no conflicting `maxLength`. Generated
default-suite tests compare both schemas with actual messages and the owning principal-type enum. See [name update composition](agent-name-updates.md) for mandatory persistence fences, void
synchronous dispatch and post-commit facts. These additive components create no Tool, endpoint or handler result.

### Feature provisioning (v0.5.0)

`Fight.AccessControl.ProvisionFeatures` describes the required nullable `default_permission_name` string and paired
nullable `actor_kind`/`actor_id` provenance. Non-null pairs preserve User/Agent/System/Anonymous kind; the latter two
require fixed nil IDs. See [current provisioning composition](feature-provisioning.md#optional-atomic-audit-unreleased). This is
raw consumer configuration: a missing Feature requires a canonical resolvable Permission name, but a no-creation
pass ignores unused configuration. The schema therefore adds no name-pattern constraint. Candidate references come
from consumer-composed discovery, not an HTTP payload or serialized scanner. See [atomic provisioning](feature-provisioning.md).
This additive component introduces no endpoint or activation-readiness result. Generated-schema tests compare it
with actual command serialization in the default suite. The additive
`Fight.AccessControl.ValidateFeaturePreparation` empty query and `FeaturePreparationResult`/`FeaturePreparationIssue`
components describe the read-only configuration result from [preparation validation](feature-preparation.md).
They do not declare an endpoint, activation receipt or runtime authorization. The complete Feature capability
is included in [v0.5.0 preparation](release-0.5.0.md).

### Credential-delivery values

Worker-facing Commands, Queries and safe results are part of the catalog even when a consumer never exposes them
over HTTP. All names below have the `Fight.AccessControl.` prefix:

| Component | Canonical value |
| --- | --- |
| `ActivationOrigin` (v0.7.0) | String enum `private_invitation` or `registration`; stored activation journey for consumer template selection, not caller authority |
| `DeliverPasswordReset` | required `actor_kind` (`user`, `agent`, `system`, `anonymous`), UUID `actor_id`, `user_id` and `password_reset_delivery_id`; system/anonymous use fixed nil, never missing-origin fallback |
| `FindCredentialDeliveryStatus` | `purpose` (`activation`, `password_reset`, `email_change`) and nonempty UUID `delivery_id` |
| `FindDueCredentialDeliveries` | `at` (`date-time`, including fractional seconds) and positive integer `limit`; no default or upper bound is imposed |
| `CredentialDeliveryStatus` | Found `CredentialDeliveryStatusView`: purpose, delivery/User IDs, revision, status, due/expiry times, attempt count and nullable attempt/outcome/failure history. Required `email_change_grant_id` is the exact request UUID for `email_change` and `null` for `activation` or `password_reset`. It is distinct from `delivery_id`. |
| `CredentialDeliveryAbsent` (Unreleased) | Explicit optional absence object: required `state: absent`, not a rollback or authority claim |
| `CredentialDeliveryStatusResult` / `InvitationDeliveryStatusResult` (Unreleased) | Exactly one of the corresponding found status object or `CredentialDeliveryAbsent`; no nullable result |
| `InvitationDeliveryStatus` (Unreleased) | Found invitation state with User, status, expiry, exact activation delivery ID and required recorded `origin` |
| `DueCredentialDelivery` | Purpose, delivery/User IDs, due time, revision and status |
| `DueCredentialDeliveries` | An unpaginated array of `DueCredentialDelivery`; an empty array is valid |
| `FindExpiredCredentialDeliveries` | Explicit fractional `at` and required integer `limit` 1–100; runner guidance 50, no constructor default |
| `ExpiredCredentialDelivery` | Purpose, exact delivery/User IDs, required nullable `email_change_grant_id`, fractional expiry instant, nonnegative revision and safe delivery status |
| `ExpiredCredentialDeliveries` | Unpaginated array of exact expired work, maximum 100 items; empty is valid |
| `ExpireInvitationDelivery` / `InvitationDeliveryExpired` | Required typed actor kind/UUID provenance, User/activation delivery UUIDs and fractional occurrence time |
| `ExpirePasswordResetDelivery` / `PasswordResetDeliveryExpired` | Typed `actor_kind` plus actor UUID, User/password-reset delivery UUIDs and fractional occurrence time |
| `ExpireEmailChange` / `EmailChangeExpired` | Required typed `actor_kind` plus UUID `actor_id`, User/email-change grant UUIDs and fractional occurrence time; both shapes use the same expiry contract |

The v0.7.0 `ActivationOrigin` component is a standalone scalar contract. It does not add an origin input to
Commands or fields to due Views. The Unreleased invitation status View now separately exposes recorded `origin`. `CredentialDeliveryInvocation` remains sensitive and non-serializable, with
no OpenAPI payload schema; consumers use its required typed origin in provider code. See the
[current activation-origin composition](credential-delivery.md#activation-origin-v070) for required grant
persistence/CAS and provider changes. Generated default-suite tests compare the component with the owning enum's
serialized round trips; this does not qualify consumer template composition.

All canonical fields are required, including `last_attempt_at`, `last_outcome_at` and `last_failure`, whose values
may be null. Non-null `last_failure` is only `retryable_provider`, `unexpected_provider` or `permanent_provider`;
arbitrary provider details are not exposed. Attempt counts start at zero. Revisions retain the nonnegative integer value
validated by the owning snapshot. The generic status Query checks a nonempty
string; its handler resolves a purpose-specific UUID, consistent with the catalog's identifier convention.

`InvitationDeliveryStatus` and `CredentialDeliveryStatus` use exactly `pending`, `claimed`, `retry_pending`,
`delivered`, `permanent_failure`, `expired` and `invalidated`. `DueCredentialDelivery` admits only `pending`, `claimed`
and `retry_pending`; terminal states are not due-work values. The obsolete `failed` and `confirmed` values are no longer
admitted. These safe results describe no credential, ciphertext, destination email, or claim
token. The status View component intentionally omits the PHP `View` suffix, like the existing invitation component.

Unreleased `JSend.Success.InvitationDeliveryStatus` and `JSend.Success.CredentialDeliveryStatus` reference their
explicit `*StatusResult` unions. Found objects retain their status fields; absent objects are `{"state":"absent"}`.
Update nullable callers, invitation View construction (`ActivationOrigin` required) and generated clients directly;
no nullable facade or legacy schema mode is provided. Internal correlation/storage faults are not success/absence.
`JSend.Success.DueCredentialDeliveries` still wraps the array directly, without ResultSet pagination. Consumers own
HTTP/absence presentation rather than receiving a package-defined endpoint or status code. Schemas grant no access:
consumer entry-point authorization and delivery invocation remain unchanged.

The v0.5.0 `JSend.Success.ExpiredCredentialDeliveries` likewise wraps its array directly. Expiry facts reference
exact command-shaped payload components; this adds no endpoint or event-replay guarantee. The email grant identity
is non-null exactly for email work, where cleanup expires full authority/reservation even when delivery is terminal;
it is null for invitation/reset. All expiry fields are required and secret-free. See
[expiry composition](credential-expiry.md) for mandatory repository/binding changes, protected dispatch and restart.
These additions/integration changes belong to v0.5.0, not a patch to an older release.

The invitation status enum correction is breaking under
[ADR 0007](../planning/adr/0007-openapi-schema-metadata-distribution.md) and belongs in this minor `0.x` release;
published v0.4.0 is not replaced. Recompose consumer documents and regenerate clients as appropriate when adopting
v0.5.0. Version selection, certification and publication remain distinct.

### Agent delivery values

The v0.5.0 `ListDueAgentDeliveries` component mirrors the bounded worker Query, including required `limit`
(1–100, constructor default 50), original scope and registered destination binding. `DueAgentDeliveries` is an
unpaginated array of confirmed safe `AgentOperationView` payloads, not a ResultSet. Its shared `AgentOperationKey`,
`AgentIssuance`, and confirmed/indeterminate `AgentOperation` schemas contain no delivery material, claims, receipts
or decryption handles. `JSend.Success.DueAgentDeliveries` is optional. These worker-facing value contracts introduce
no endpoint or authorization policy; see [recovery composition](agent-delivery-recovery.md).
`ListAgentDeliveryMaintenance` describes original scope/destination, `material` or `cleanup` work, bounded
`batch_size` (default 50; 1–100), `cleanup_grace_seconds` (default 86400; 1–604800) and required nullable UUID `after`.
`AgentDeliveryMaintenance` is a bounded array of confirmed safe operation views. `CountAgentDeliveryKeyReferences`
accepts only an opaque `key_version`; `AgentDeliveryKeyReferences` is a nonnegative global diagnostic integer, never
key-retirement permission. `AgentMaintenanceResult` mirrors the safe backed result enum. See
[maintenance composition](agent-delivery-maintenance.md); no key paths, ciphertext, endpoint or raw-secret output is added.
Generated Agent discovery/maintenance schema integration tests run in the default PHPUnit/build pipeline without
contributing incidental Domain/Application execution to statement coverage. Release certification remains separate.

Use `Authentication.BrowserResponse` for browser JSON: it has no refresh token and rejects extra fields,
so the consumer may issue that credential only in an `HttpOnly` cookie. The PHP `TokenSet` refuses native
serialization and redacts both credentials in ordinary PHP debug output. Do not log or persist the object or
its credentials. Read the getters explicitly to build the selected transport response. Use
`Authentication.TokenSet` for an explicit portable body-token profile; it includes
the required `refresh_token`, with no example. Request-only passwords and
credentials are write-only and intentionally have no examples.

`CreatedResource` represents `{"id":"<uuid>"}`. A mutation may instead return
its relevant safe resource. `JSend.Success.Empty` represents
`{"status":"success","data":null}` for a body-bearing response; an HTTP 204
has no body or schema. Typed JSend success envelopes are optional consumer response
choices; failures and errors remain consumer-owned.
