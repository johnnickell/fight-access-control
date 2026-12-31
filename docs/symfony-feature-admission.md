# Optional Symfony Feature admission

Select `Adapter\Http\Symfony\EventSubscriber\FeatureSubscriber` explicitly, independently of
[PermissionSubscriber](symfony-permission-admission.md). It restricts availability; **ON never authorizes an action**.
It installs no routes, firewall, services, grants, scanner, persistence or business checking message/transaction/audit.
Consumer authentication's existing session/nonce effects remain separate. This qualifies HttpKernel components,
not every FrameworkBundle/container/firewall or a real consumer installation.

## Registration and trusted actions

```php
use Fight\AccessControl\Adapter\Http\Symfony\EventSubscriber\FeatureSubscriber;
use Fight\AccessControl\Adapter\Http\Symfony\EventSubscriber\PermissionSubscriber;
use Fight\AccessControl\Adapter\Http\Symfony\RequestAuthentication;
use Fight\AccessControl\Application\AccessControl\Action\SelectedAction;
use Fight\AccessControl\Application\AccessControl\Feature\Admission\FeatureAdmission;
use Fight\AccessControl\Application\AccessControl\Feature\FeatureRequirements;

// $matcher is the same immutable UrlMatcher used by RouterListener (priority 32).
// $authorityFactory: Closure(Request): ?RequestAuthority constructs fresh actual User/Agent providers.
$authentication = new RequestAuthentication($authorityFactory);
$eventDispatcher->addSubscriber(new FeatureSubscriber(
    $matcher,
    $authentication,
    new FeatureAdmission($featureAvailability)
));
// Optional, not required for Feature admission; share this exact authentication instance:
// $eventDispatcher->addSubscriber(new PermissionSubscriber($matcher, $authentication));

// Attributes alone suffice. To add explicit trusted route requirements (including closures):
$routes->get('reports')->setDefault(FeatureRequirements::class, new FeatureRequirements(
    SelectedAction::method(ReportAction::class, 'handle'),
    'report-rollout'
));
// For a closure use SelectedAction::closure($sameRouteClosure).
// Construct HttpKernel with handleAllThrowables: true and the safe native owner below.
```

The factory returns null only for deliberate absent authentication, never for broken credentials, incomplete snapshots,
conflicting identities or failed storage. Select real `RequestAuthority::user()` or `::agent()` providers using the
actual request credentials and signed method/authority/path/query/body. A native token, copied SecurityContext,
role label or incoming route/header is not authentication. No firewall or role-to-Permission mapping is supplied.

The subscriber rematches trusted native defaults and requires exact `_route` and raw `_controller` equality with
native routing. It ignores copied FeatureRequirements attributes. Trusted route requirements must describe that exact
SelectedAction; malformed/wrong bindings are safe faults, not missing-Attribute public fallback. Shared
[effective requirements](feature-references.md) retain cumulative class/method/interface/parent/overridden/repeated
and route conjunction, with validation before deduplication. No second merger or controller construction for reflection.
Absent requirements mean no Feature restriction, **not PUBLIC Permission admission**.

Supported forms are `Class::method`, `[Class::class, 'method']`, invokable class-string, `[$object, 'method']`, invokable
object and the exact route closure. Inherited and overridden public methods retain ancestor gates. Service IDs/aliases,
function strings, magic dispatch, ambiguous arrays and unsupported controller forms fail closed; they are not silently
unprotected. This is deliberately narrower than every possible FrameworkBundle controller resolver. Native resolved
controller code is checked again at `kernel.controller` priority 256 before native validation and authorization.
See [Symfony native order](symfony-permission-admission.md#native-order-controllers-and-authorization-attributes)
for the installed Common version. Mutating trusted
routes or replacing controllers after this integrity checkpoint is not supported: consumers must qualify their listener
ordering and prohibit such late replacement, including custom argument resolvers. Routes/matchers must be immutable,
deterministic and side-effect-free; matching also occurs at the integrity checkpoint.

## Source-linked runtime flow

### Authentication snapshot lifetime

This view shows native dispatch order in the accepted implementation at
`43a282217f1507a5e37f43e23e86258f35a44667`. Arrows show event order, not class dependencies.

```mermaid
flowchart TD
    Reset["1. Request 64: either subscriber clears the snapshot"] --> Route["2. Native RouterListener at 32 if reached"]
    Reset -->|early response before routing| Response["Native response listeners"]
    Route -->|routing fault| Exception["Native exception listeners"]
    Route -->|route selected| Gates["3. Request 16: Permission and Feature in registration order"]
    Gates -->|refusal or fault| Clear["Clear dispatch state and snapshot, then rethrow the same error"]
    Clear --> Exception
    Exception -->|if handled| Response
    Gates -->|both pass| Action["Continue native controller flow with one authentication result"]
```

See the request callbacks in [FeatureSubscriber](../src/Adapter/Http/Symfony/EventSubscriber/FeatureSubscriber.php)
and [PermissionSubscriber](../src/Adapter/Http/Symfony/EventSubscriber/PermissionSubscriber.php) and the
shared cleanup in [RequestAuthentication](../src/Adapter/Http/Symfony/RequestAuthentication.php).
This view assumes the reset listener runs before custom short circuits. It omits downstream integrity checks
and does not cover reentrant dispatch of the same mutable request.

### Feature admission details

```mermaid
flowchart TD
    Route[RouterListener request 32: native route] --> Gate[FeatureSubscriber request 16: trusted rematch]
    Gate --> Metadata[SelectedController to SelectedAction to FeatureRequirements]
    Metadata --> Auth[RequestAuthentication: actual dispatch-owned provider]
    Auth --> Restrict[FeatureAdmission to FeatureAvailability: fresh bindings and settings]
    Restrict -->|ordinary OFF or unmet PREVIEW| Missing[Application ResourceNotFound]
    Restrict -->|configuration or operational fault| Error[Private throwable]
    Restrict -->|available, not authorized| Resolve[Native controller resolution and construction]
    Resolve --> Integrity[FeatureSubscriber controller 256: selected code integrity]
    Integrity --> Validate[Common validation and native arguments and IsGranted]
    Validate --> Action[Consumer action and normal response listeners]
    Missing --> Safe[Common safe Symfony owner at exception 64]
    Error --> Safe
    Safe --> Response[Selected safe JSON then actual response listeners]
```

Maintained owners: [FeatureSubscriber](../src/Adapter/Http/Symfony/EventSubscriber/FeatureSubscriber.php),
[SelectedController](../src/Adapter/Http/Symfony/SelectedController.php),
[dispatch authentication](../src/Adapter/Http/Symfony/RequestAuthentication.php),
[shared admission](../src/Application/AccessControl/Feature/Admission/FeatureAdmission.php) and
[native behavioral fixtures](../tests/Adapter/Http/Symfony/EventSubscriber/FeatureSubscriberTest.php).

| Boundary | Qualified meaning |
| --- | --- |
| kernel.request 64 | Clear the request snapshot before native routing, without selecting authentication. |
| kernel.request 16 | Feature admission after routing, before lazy native controller resolution/construction. |
| Already-created objects, bootstrap/container or earlier listeners | Construction already happened; no universal pre-construction guarantee. |
| kernel.controller 256 | Confirm resolved action association; construction has already happened. |
| Validation / arguments / IsGranted / action | Ordinary Feature denial skips these; native authorization remains independent. |
| Closure validation | Common's method validation subscriber does not validate closures. Consumer validation remains owned. |
| IsGranted | Explicit supported HTTP status 403 composes; default Security Core exception remains unknown 500 absent qualified translation. |

## Availability, context and lifetime

After valid Feature/Permission identity and binding checks: OFF denies everyone, PREVIEW needs the existing concrete
User Role-derived or Agent direct bound Permission ID, ON passes even deliberately anonymous callers. Every explicit gate
reads fresh settings. Missing definitions, wrong names/IDs, broken bindings and provider/storage/metadata faults are
safe 500, not disabled Feature 404 or anonymous fallback. Known authentication refusal remains 401 only with a valid
consumer-selected challenge. Captured principal grants are not refreshed by fresh Feature settings or promised as live
authority for later/background execution.

Share **one RequestAuthentication instance** across cooperating Feature and Permission subscribers. Its WeakMap is keyed
by the actual RequestEvent dispatch, not a mutable/copyable request attribute or singleton principal. It selects one
request-owned provider; concrete providers cache their authenticated snapshot, so applying both gates does not replay an
Agent nonce. Each gate retains its own requirements. Public Permission admission cannot bypass Feature restrictions or
erase the trusted context selected by Feature admission; Feature ON cannot bypass Permission requirements.

Sequential dispatches, including reuse of a completed Request object, start without the earlier snapshot. Both
subscribers clear it before native routing, without invoking the provider. A refusal or fault in either gate clears
any shared snapshot before exception and response listeners, regardless of gate order. Each nested subrequest uses a
**distinct Request object** and its own credentials. Clearing a child does not clear its parent's snapshot. Copied parent
routing/context is not delegation: clear copied routing attributes when changing targets; conflicting targets fail closed.
Independently authenticated Agent children
need their own valid signed request/nonce. Symfony restores RequestStack on success and handled faults. Reentrant use of
the same mutable Request object is unsupported. Retained request attributes are snapshots, not future authentication.

## Safe errors and native limits

With the current package's [Common `^2.0.0`](common-v2.md) constraint, select its actual `SafeSymfonyExceptionSubscriber` and
`SafeErrorController`, with SafeHttpErrorPolicy,
a redaction-aware SafeHttpDiagnostics sink and optional SafeHttpProjector, explicitly at kernel.exception **64**, ahead
of ErrorListener's raw logger at 0. Use `handleAllThrowables: true`. Do not add a Feature reporter/renderer, PSR wrapper or
legacy/debug fallback. See the [native composition and validated metadata](symfony-permission-admission.md#one-common-native-safe-error-owner).
Only ordinary FeatureUnavailable is translated to generic Application ResourceNotFound. No message/code/cause parsing or
outward Domain inheritance. Safe JSON contains no Feature name, status, Permission binding or diagnostics.

Common attempts one report before presentation; the sink must redact before any formatter/logger. Sink/projector,
invalid headers/challenges, encoder/render failures use finite fixed generic 500 fallback, never diagnostics. Failed
reporting is not successful delivery and is not retried. Actual response listeners still run and are consumer-owned;
a malicious/broken later listener can invalidate safety. Native authentication challenges, Allow and canonical string
Retry-After need valid allowlisted metadata; missing required or invalid metadata is safe 500, not guessed repair.

Negotiation is not a universal JSON policy: exact XHR selects JSON; otherwise application/json must precede text/html in
Symfony's quality-ordered acceptable types. HTML preference, missing Accept and wildcard delegate to native logging/HTML
and **are not qualified redacted**. No consumer debug/HTML/bootstrap/sink/proxy/crypto/persistence/storage/scanner/runtime
qualification follows from these component tests. Keep MCP/OAuth entry points outside this ordinary-HTTP composition;
PUBLIC is not protocol exclusion. No MCP envelope or OAuth challenge replacement is authorized.

## Verification and optional dependencies

Native tests cover Feature-only forms/statuses/User/Agent/anonymous/faults, inherited/repeated/route conjunction,
construction/validation/arguments/IsGranted, forged and swapped targets, sequential/nested requests and combined Agent
nonce/context behavior in both orders. Existing native safe-owner tests retain header/negotiation/projector/encoder/render
and actual response-listener proof; Feature tests additionally exercise ordinary refusal and failed sinks through that
same actual owner. These fixtures are not real consumer authentication/firewall, persistence, sink or deployment proof.

Symfony components remain dev dependencies and optional suggestions, not core requirements. The current package
requires [Common `^2.0.0`](common-v2.md). Both the Common 2 floor and ordinary lanes resolved Common v2.0.0 and
Symfony EventDispatcher, HttpFoundation, HttpKernel, Routing and Security HTTP 8.2.1 on PHP 8.5.13. They did not
retest the exact lower Symfony bounds with Common 2. Native Security HTTP/IsGranted is independently optional.

The historical minimum combination used Common 1.5.1, EventDispatcher 8.1.5, and HttpFoundation, HttpKernel,
Routing and Security HTTP at 8.1.11. TASK-00173's earlier Common 1.5.0 lane and TASK-00177's later qualification
retain their original subjects. See the [current reconciliation](http-permission-admission.md#current-portable-admission-reconciliation-unreleased).
Canonical TASK-owned handoff retains exact installed source refs, lanes, logs, warnings and complete gate/coverage proof;
independent Review and nonvisual QA remain necessary for acceptance.
