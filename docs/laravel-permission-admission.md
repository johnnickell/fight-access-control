# Native Laravel Permission admission (Unreleased)

`Adapter\Middleware\Laravel\PermissionMiddleware` is an explicitly selected native route middleware. It delegates to
shared inward `PermissionDeclaration`, `RequestAuthority` and `PermissionAdmission`; it is not a PSR-15 wrapper,
a guard, a grant issuer or a Feature gate. TASK-00178 connects it to shared portable
[RequiresPermission requirements](permission-requirements.md), without a second policy engine. See the
[shared admission contract](http-permission-admission.md) for deliberate PUBLIC/AUTHENTICATED/PROTECTED modes,
User Role-derived versus Agent direct Permissions and separate target-scope authorization.

## Install and select deliberately

The current package requires [Common `^2.0.0`](common-v2.md). The listed native ranges are Laravel framework
`^13.40.0`, Symfony HttpFoundation/HttpKernel `^8.1.11` and Event Dispatcher `^8.1.5`. Laravel is a dev fixture and
optional suggestion, not a required production framework. A consumer selecting Laravel installs and maintains its
native components:

```sh
composer require laravel/framework:^13.40.0 symfony/http-foundation:^8.1.11 symfony/http-kernel:^8.1.11
```

Historically, the Laravel adapter excluded Common 1.4.0: a fallback encoding failure could throw, causing recursive
native reporting and private renderer-fault escape. Common 1.4.1 supplied the terminal native response; TASK-00146
requalified categories, privacy and fallback on Common 1.4.2. See [ordinary HTTP contracts](ordinary-http-failures.md).

AccessControl adds no competing handler, logger or renderer. Installing this package activates neither middleware
nor error handling and does not replace consumer bootstrap, authentication, routes, persistence or diagnostics.

## Bind exact trusted routes and actions

Build bindings **after** the actual serving routes have been registered/loaded, before serving requests. Bind the
same native Route objects used by the Router, not copies, route names, callback names or request attributes. A
private definition-only WeakMap associates each Route with its original `uses` action and optional explicit declaration.
On each entry, `SelectedRouteAction` reads the actual normalized action without constructing its controller;
`PermissionRequirements` composes its complete class/interface/method ancestry with that route declaration.
Use null for Attribute-only protection; repeated, inherited and overridden-parent requirements accumulate.
PROTECTED route additions also accumulate. Every native Attribute is validated before effective deduplication;
raw PermissionDeclaration list/type/mode/duplicate validation is unchanged. PUBLIC/AUTHENTICATED conflicts with
Attributes reject before authentication. Missing Attributes do not imply PUBLIC.
Unknown/unbound routes, a missing/changed/unsupported action, duplicate bindings and malformed/missing effective
policy fail closed as configuration faults. Two routes using the same callback do not share a declaration automatically.

The following is consumer composition, not a package service provider. `$app` is the actual Laravel Application,
`$router` its Router, `$kernel` its HTTP Kernel, and `$authorityForRequest` a trusted request factory described below.
The controller and Permission names are consumer-selected examples, not new package grants.

```php
use Fight\AccessControl\Adapter\Middleware\Laravel\PermissionMiddleware;
use Fight\AccessControl\Application\AccessControl\Authorization\Admission\AdmissionMode;
use Fight\AccessControl\Application\AccessControl\Authorization\Admission\PermissionDeclaration;
use Fight\AccessControl\Domain\AccessControl\Permission\PermissionName;
use Illuminate\Routing\Middleware\SubstituteBindings;

$protected = $router->get('/profile', $profileController)
    ->middleware([PermissionMiddleware::class, SubstituteBindings::class]);
$public = $router->get('/public', $publicController)->middleware(PermissionMiddleware::class);
// $attributedController has class/method RequiresPermission declarations.
$attributed = $router->get('/attributed', $attributedController)->middleware(PermissionMiddleware::class);

$app->instance(PermissionMiddleware::class, new PermissionMiddleware(
    $router,
    [
        [$protected, new PermissionDeclaration(AdmissionMode::PROTECTED, [
            PermissionName::fromString('AGENT_PROFILE_READ')
        ])],
        [$public, new PermissionDeclaration(AdmissionMode::PUBLIC)],
        [$attributed, null]
    ],
    $authorityForRequest
));
$kernel->prependToMiddlewarePriority(PermissionMiddleware::class);
```

Use actual protected route groups/controller middleware as appropriate; merely registering bindings does not
attach middleware. Every protected entry must execute it. Do not remove/exclude it, disable native middleware,
change routes/actions while serving or assume direct controller/bus calls pass through routing. Native priority
must put admission before protected binding/validation/dispatch. Authentication selection that must precede it
is separately composed by the consumer; the prepend example assumes the factory obtains trusted authentication
without depending on a later route middleware. Never move protected business work into earlier authentication,
route-matching events, constructors, middleware discovery or bootstrap.

Route caching serializes/reconstructs routes, not the middleware's WeakMap or factory. Rebuild bindings from the
actual loaded serving RouteCollection on each application boot; this slice does not qualify compiled route-cache,
resource-route generation or hot route replacement. No route-name lookup or permissive cache-miss fallback exists.

## Trusted authority and request lifetime

The factory has the contract `Closure(Illuminate\Http\Request): ?RequestAuthority`. Select **one** trusted path:

- For a User, create a fresh `CurrentPrincipalProvider` using trusted `AuthenticationContextProvider` claims and
  `AuthoritativePrincipalResolver` with current User/session/Role/Permission repositories and clock; return
  `RequestAuthority::user($provider)`.
- For an Agent, obtain a trusted `SignedAgentRequest` bound to the actual method, authority, path, normalized query
  and body/digest, and create a fresh `CurrentAgentPrincipalProvider` with real verifier/decipher, current
  Agent/Permission repositories, nonce consumer and transactional boundary; return
  `RequestAuthority::agent($provider, $signedRequest, $correlationId)`.
- Return null only for intentional absence. Provider/configuration/storage failures throw; never convert an opaque
  failure into anonymous/public access or a fallback User/Agent guard. Integer codes, role labels, administrator
  names, OAuth scopes, copied Permission arrays, request attributes, headers and route parameters are not grants.

PUBLIC skips authority selection and clears any copied context; AUTHENTICATED requires a valid selected authority
without a Permission requirement; PROTECTED checks every declared Permission conjunctively. A missing declaration
is not PUBLIC. Shared inward admission maps only deliberate authentication rejection to AuthenticationRequired;
incomplete Agent Permission snapshots and opaque resolution/storage faults remain server errors.

On every middleware entry, the request's `SecurityContext::class` attribute is removed before checking target or
selecting authority. Successful non-public admission publishes its immutable snapshot there. When composing
[native Feature admission](laravel-feature-admission.md), pass the same Laravel `RequestAuthentication` instance
to both gates. Their private active-chain state preserves an already trusted context across public/empty gates
and selects one provider without another authentication/nonce consumption; copied attributes are never authority. The middleware may be
reused, but its factory must not close over a cached principal/request/provider singleton. Multiple Permissions
share that request's single authentication/nonce consumption. Reusing the same signed nonce on a later request
fails; the adapter does not reauthenticate for each Permission or replay an original nonce for continuation.

Sequential reused-container/request journeys, exception recovery and distinct nested native `Kernel::handle()`
requests are exercised. Each nested request receives its own trusted selection, not the parent's context; the
parent request object's admitted snapshot remains unchanged. Laravel's container request, router current route and
facades are process-global mutable state: these tests do **not** promise automatic ambient-state restoration after
nested dispatch or concurrent/coroutine safety. The consumer owns native request-stack/sandbox restoration and
must not use a nested request's ambient state to authorize parent work. Do not recursively dispatch the same Request
object or treat an already admitted object as an authority lease. Subsequent pages/disclosures/background work need
[current continuation checks](agent-continuation-authorization.md) and independent scope checks at their real owner.

## Supported native order and construction limits

Actual Kernel/Router fixtures exercise closure actions, `Class@method`, `[Class, method]`, invokable classes,
static `Illuminate\Routing\Controllers\HasMiddleware` and legacy `Illuminate\Routing\Controller` middleware.
Controller middleware alone is also exercised for the latter two forms; requirements still come from explicit
trusted Route/action bindings plus portable controller attributes, never unvalidated middleware string arguments.
Laravel normalizes method arrays and invokable classes to Class@method; inherited actions use the selected concrete
class, preserving parent requirements. Closures use an explicit trusted route declaration and exact closure identity;
a RequiresPermission on a closure is an invalid PHP function target. Container aliases, magic methods and arbitrary
handler forms without supported class/action metadata are rejected, not resolved through a guard or constructed merely
for inspection.

| Form / stage | Qualified ordering |
| --- | --- |
| Closure, ordinary method-string/array and invokable controller without legacy discovery | Denial before bindings, validator, controller construction, FormRequest authorization/rules, method provider, action and bus work |
| Static HasMiddleware | Discovery executes static middleware metadata before admission; instance construction/action are not reached on denial |
| Legacy Controller/getMiddleware | Native discovery constructs the controller **before admission**, even if Permission middleware is also route-attached; constructor is not protected |
| Admitted FormRequest journey | Admission → binding → validator → construction → form authorization/rules → method provider → action/bus → final response |

Static metadata code, native attribute constructors, earlier listeners/global middleware and arbitrary eager container
resolution are not authorization proof. Portable Permission metadata does not activate Feature evaluation. Keep constructors/discovery free of protected side effects. Consumers qualify their exact native
forms, middleware groups/priority, parameter binding, caches and alternative/direct/worker entry points.

## One Common-owned safe reporting and rendering boundary

Explicitly select the actual `Fight\Common\Adapter\Http\Laravel\SafeLaravelExceptionHandler` for
`Illuminate\Contracts\Debug\ExceptionHandler`. Bind `SafeHttpErrorPolicy`, **one redaction-aware**
`SafeHttpDiagnostics` implementation and, optionally, `SafeHttpProjector` before resolving that handler:

```php
use Fight\Common\Adapter\Http\Error\SafeHttpDiagnostics;
use Fight\Common\Adapter\Http\Error\SafeHttpErrorPolicy;
use Fight\Common\Adapter\Http\Laravel\SafeLaravelExceptionHandler;
use Illuminate\Contracts\Debug\ExceptionHandler;

$app->instance(SafeHttpErrorPolicy::class, new SafeHttpErrorPolicy());
$app->instance(SafeHttpDiagnostics::class, $redactingDiagnostics);
$app->singleton(ExceptionHandler::class, SafeLaravelExceptionHandler::class);
```

`$redactingDiagnostics` is consumer-owned and must redact exception messages, causes, traces, credentials and private
payloads before any external formatter/logger. A sink interface alone proves no redaction. Do not add raw reportable
callbacks, a second native/PSR renderer, an unsafe legacy fallback or another reporting subscriber. On the selected
native JSON path Common reports once per Throwable object before raw report methods/callbacks/context/default
formatters, even normally ignored Laravel failures. A failed sink is one **unsuccessful attempt**, not successful
delivery; it is never retried and skips projection. A reused Throwable remains deduplicated; separate failures on
later requests remain reportable.

Common translates supported native Laravel/HTTP types and applies shared type policy. Known refusals are distinct
from opaque provider/storage/configuration failures; codes/messages/causes/projector guesses do not select status.
A consumer projector receives the original failure and classified status after reporting, and may supply only
intentionally public finite output. It cannot turn an unknown type into 401/403. Never echo raw Throwable text.

- A 401 requires a valid **consumer-selected** WWW-Authenticate challenge (for example Signature), never a universal
  Bearer assumption. Missing/bad challenge yields safe 500, including native AuthenticationException.
- Supported native Allow and canonical decimal-string Retry-After metadata are validated; duplicate/misapplied/invalid
  headers fail safe. Arbitrary exception headers are not copied. A 405 requires Allow. Application retry hints remain
  private unless explicitly enabled in the selected policy.
- Object/nonfinite/deep/invalid-UTF-8 projection, malformed metadata, sink/projector/primary encoder faults use generic
  500 fallback. Common 1.4.1 additionally contains fallback encoding failure with fixed pre-encoded native JSendResponse
  bytes: `{"status":"error","message":"Internal server error."}`, Content-Type application/json, no selected error
  headers. It bypasses failed collaborators/encoder rather than recursively reporting a new private renderer fault.

## Negotiation, final response and limits

The handler selects the safe JSON path using actual Laravel `expectsJson()`: JSON-preferred Accept and XHR with
wildcard Accept are exercised; HTML-preferred, explicit HTML XHR and missing Accept delegate to Laravel. That
**non-JSON delegation is not a sanitizer**: consumer render callbacks, exception render methods and debug HTML may
run. Choose a JSON-only endpoint contract or independently qualify safe HTML composition; do not claim this package
makes arbitrary HTML/debug routes safe. Request debug flags do not switch the selected JSON handler to raw output.

Actual RequestHandled final header processing, native response type/getData, prepare/sendContent, persistent encoder
fault and later independent failure/success are exercised. Process death/OOM, arbitrary final middleware/observer/
send/shutdown faults, external server/proxy behavior and consumer diagnostics are outside that proof. No package
handler can sanitize untrusted response changes after it returns. Keep MCP JSON-RPC/Tools and OAuth protocol entry
points/envelopes separate from this ordinary HTTP/JSend composition.

## Tagged minimum evidence and consumer qualification

The Common 2 floor and ordinary lanes both used Common v2.0.0, Laravel 13.46.0 and the listed Symfony components
at 8.2.1. TASK-00105's earlier exact framework-minimum evidence is historical, not a retest with Common 2.
See [current qualification limits](ordinary-http-failures.md#consumer-obligations-and-evidence-bounds).
Keep Laravel test bootstrap in a separate PHP process from CI4. Use `./bin/phpunit` or `./bin/quality`; raw PHPUnit misses
the required helper deferral.

Consumers
must qualify real bootstrap/guards/routes, complete target binding, order/construction, service reset/nesting, nonce
atomicity, storage/crypto, scope/grants, safe sinks/projectors, proxies, workers and deployed runtime before adoption.
The combined all-five-framework release remains unfinished; no release, adoption or deployment is authorized here.
