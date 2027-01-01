# ADR 0012: AccessControl v1 compatibility contract

## Decision

Starting at `1.0.0`, AccessControl versions its intentional consumer contracts by their effect on consumers. The
first stable tag defines the baseline; later stable additions join it when released. This policy does not declare
`1.0.0` ready or published. [ADR 0011](0011-pre-v1-current-contract-only.md) remains in force for pre-v1 releases;
there is no retroactive promise for their signatures, payloads or stored formats.

### What is stable

For a stable release, use its tagged [capability](../../docs/capabilities.md) and composition guides together with
the declarations and schemas they identify. A seam is supported when the release documents it for consumers to
call, instantiate, implement, register, store or exchange. Those uses are separate promises: documenting a type
as a result does not promise its constructor or subclassing hooks, and documenting a constructor does not make
every method or collaborator an extension point. When adding a public contract, name the supported use in the
guide and release notes. A source inventory, Composer autoload entry, example fixture or PHP `public` modifier
is not by itself an offer of support.

| Surface | Supported contract |
| --- | --- |
| Direct PHP use | Documented factories, constructors, methods and returned values for identity, authentication, sessions, authorization and other shipped capabilities, including the [synchronous User entry points](../../docs/user-authentication.md). Preserve callable names, parameter order and names (including PHP named arguments), compatible types, defaults, accepted inputs, results and side effects. Subclassing or overriding is supported only where the tagged guide explicitly offers it. |
| Messages and outcomes | Documented Commands, Queries, Events, handler bindings and results across User lifecycle and credential delivery, RefreshSession, Role and Permission, Feature and managed policy, Agent and Agent credential operations, and optional Audit. Examples: [`RegisterUser` and `UserRegistered`](../../docs/user-registration.md), `ListActiveSessions`, and [`ProvisionAgent` and `GetAgentOperation`](../../docs/agent-integration.md). Preserve canonical `fromArray()`/`toArray()` for serializable messages, keys and types, requiredness and nullability, documented enum values and discriminators, and the meaning and ordering of writes, reads and events. A dispatch acknowledgement is not an issuance or delivery result. Synchronous secret-bearing inputs and results are not serialized message contracts. |
| Host extension points | Documented interfaces the host implements or supplies: aggregate read/write repositories such as [`UserRepository`](../../src/Domain/AccessControl/User/UserRepository.php), audit and durable delivery ports, transactional Unit of Work, clocks, password/token/credential and cipher services, authority providers, and opt-in adapter callbacks and bindings for supported recipes. Preserve the documented rules for hydration, uniqueness, expected-state comparisons, atomic coupled writes and fences held through the transaction. A new required method can break an implementation even when no consumer call changes. |
| Behavior and failures | Documented success, refusal, absence, validation and typed exceptions or error categories; authorization and transaction, recovery and publication behavior. Preserve documented safe status, header and error mappings only where an explicitly supported optional adapter owns them. Private exception prose, debug details, logs and unspecified failure ordering are not compatibility contracts. |
| Wire and distribution | Published canonical value and safe result projections, and the component names, references and validation shapes in the opt-in [`Fight.AccessControl.*` OpenAPI catalog](../../docs/openapi-composition.md). Preserve secret exclusion and distinct browser and portable token projections. The documented package name, production autoload, exported integration entry points (including [`openapi/bootstrap.php`](../../openapi/bootstrap.php)), and runtime/dependency support are part of the contract. Schema anchor class names and arbitrary PHP object-to-JSON casts are not. |

The [first Super Admin composition guide](../../docs/super-admin-bootstrap.md) identifies the intended stable
PHP bootstrap message, handler registration, evidence/eligibility port, transaction, failure and recovery promises.
This is not a native CLI or PostgreSQL adapter promise, and package checks do not qualify a host.

Private helpers, `@internal` classes, undocumented wiring and extension hooks, test doubles, tools and generator
internals remain outside the promise. Hosts still own routes, entry-point and record/tenant authorization,
framework bootstrap, persistence schemas and transactions, queues, keys and sinks, deployment, and any HTTP or
MCP presentation not explicitly provided by a supported adapter. Package admission or a schema does not grant
authority or qualify that host composition.

### Data written under a stable contract

Within a stable major line, a newer release must still be able to read valid data produced under a promised
persisted contract by an earlier release in that line, through the documented repository and hydration boundary.
Protect the meaning of canonical fields and encodings, identities, revisions, generations, retained operation
keys, receipts and tombstones. For example, a v1 upgrade must not make a valid retained Agent operation receipt
unreadable or treat that receipt as absence and permit another issuance. See the
[cohort contract](../../docs/agent-operation-cohorts.md) and [restoration safety](../../docs/agent-restoration-safety.md).

This is forward upgrade readability for promised data, not a native PHP serialization format, a package-owned
SQL schema, automatic conversion of pre-v1 data, mixed-version writers, or an old binary reading new data.
Host owners still implement and qualify persistence adapters, backup, recovery and any host migration. A release
that needs mixed-version operation, migration tooling or cross-version rollback must ask John to approve the
exact source and target formats, required operator steps and evidence before making that promise. Same-contract
restoration and stale-writer safety remain required whether or not a cross-version procedure is offered.

### Version by consumer impact

Follow Fight Common's [release classification and intentional public surface][common-policy] and
[deprecation rule][common-deprecation], not its tooling. Classify across every supported use and environment;
the largest consumer impact sets the minimum version change.

| Version change | Consumer impact |
| --- | --- |
| PATCH | Compatible bug fixes or relaxations that restore or preserve the existing contract. No new public feature or deprecation. |
| MINOR | Compatible public additions, opt-in features, or deprecations that keep the existing contract working. An added payload field or enum value is minor only if existing supported readers and callers still work. |
| MAJOR | Removing or renaming a supported contract, including after deprecation; incompatible behavior, signatures, errors or payloads; narrowing a supported PHP, dependency or adapter range; or making promised stored data unreadable. |

Deprecate in a minor and keep the existing use supported for at least one released minor before removing it in
the next major. Say what to use instead (or that there is no replacement) and what consumers must change. Do not
use a higher version number to bypass deprecation. If compatibility is unclear, resolve the affected contract and
evidence before classifying or releasing; do not assume a patch is safe.

### Initial runtime and optional integrations

The intended package contract is **PHP 8.5+**, with [Composer](../../composer.json) declaring `php >=8.5`,
Fight Common `^2.0.0`, `psr/http-message ^2.0` and `psr/http-server-middleware ^1.0`. Frameworks are not needed
for the core. [Local tooling](../../docs/engineering/LOCAL_TOOLING.md#focused-php-commands) has a
separate security floor; Composer's simulated platform `8.5.4` is a solver input, not a test result. The ordinary package gate has run on PHP 8.5.13, and
[TASK-00252](../tasks/archive/00252-TASK.md) separately resolved exact Common v2.0.0 on that PHP version. Neither proves
every PHP patch or future minor, every allowed dependency solution, or any real host. Operators still run patched PHP.

The table is the intended **qualification shortlist** for optional support at `1.0.0`, not an approved version
matrix. Ranges below describe the current package recipes or fixture inputs, not verified ranges. The host installs
and enables only the chosen integration. The packaged OpenAPI component contract is distinct from support for any
particular schema generator or generated client.

| Opt-in combination to consider | Package evidence and limits |
| --- | --- |
| Slim 4: PSR-15 Permission and Feature, separately or adjacent with shared request authentication | [`slim/slim ^4.15.3` and `slim/psr7 ^1.8`](../../docs/http-permission-admission.md#slim-composition); native dispatch fixtures use these components, not arbitrary PSR request implementations. |
| Yii 3: PSR-15 Permission and Feature, separately or adjacent with shared request authentication | [Router `^4.0.2`, FastRoute `^4.0.3` and middleware dispatcher `^5.4`](../../docs/http-permission-admission.md#yii-3-composition); fixtures also use DI `^1.4.1` and injector `^1.2.2`. Qualify separately from Slim. |
| Symfony: native Permission subscriber and Feature admission, separately or together | [Native recipes](../../docs/symfony-permission-admission.md) and [Feature setup](../../docs/symfony-feature-admission.md); fixtures use Event Dispatcher `^8.1.5` and HttpFoundation, HttpKernel and Routing `^8.1.11`. Optional `IsGranted` is an independent restriction, not another Permission mode. |
| Laravel: native Permission and Feature middleware, separately or together | [Laravel `^13.40.0` with the documented Symfony HTTP components](../../docs/laravel-permission-admission.md) and [Feature setup](../../docs/laravel-feature-admission.md). Fixture behavior is limited to documented route forms and request lifetimes. |
| CodeIgniter 4: native Permission before-filter and selected safe JSON errors | [CI4 `^4.7.6` Permission recipe](../../docs/codeigniter-permission-admission.md#current-verification-boundary). [Isolated Feature tests](../../docs/codeigniter-feature-admission.md#current-verification-boundary--task-00168-amendment) do not qualify Feature-native bootstrap, interception or combined lifecycle. Leave CI4 Feature-native and combined support off the launch shortlist. |
| OpenAPI 3.1 component composition | [Opt-in bootstrap and `swagger-php ^6.5` recipe](../../docs/openapi-composition.md); the local suite composes the catalog with test roots, not host endpoints or generated clients. |

Confirm with **John** which rows and exact dependency ranges to include before relying on them for launch. The
[five-family admission evidence](../../docs/http-permission-admission.md#current-portable-admission-reconciliation-unreleased)
shows what to qualify for those rows, not blanket framework support. No other optional combination is inferred
from Composer `suggest`/`require-dev` or the existence of shipped code. In particular, [MCP and live delivery
composition](../../docs/agent-live-disclosure.md) need a separate scope choice if intended at launch; neither a
Common fixture nor the core Agent lifecycle promise certifies those end-to-end compositions.

[TASK-00258](../tasks/archive/00258-TASK.md) should map the core registration, session, authorization and Agent paths to
actual consumer routes, workers, and durable storage and recovery evidence. Use the shortlist to identify the
exact adapter/version decisions; treat unapproved combinations as provisional, not as required coverage or proven
support. Record versions, scenarios and gaps for the selected combinations only. Follow the separate
[release runbook](../../docs/releasing.md) for readiness and exact-version authorization.

[common-policy]: https://github.com/johnnickell/fight-common/blob/72359a1ce2004ee06474ced912bd9d14262d164d/planning/adr/0013-compatibility-manifest-and-certification-composition.md#release-classification
[common-deprecation]: https://github.com/johnnickell/fight-common/blob/72359a1ce2004ee06474ced912bd9d14262d164d/docs/contributing.md#choose-the-change-boundary
