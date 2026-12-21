# HTTP and presentation

Use Action–Domain–Responder for HTTP use cases. Keep Architecture Decision Records distinct when using the abbreviation ADR.

An Action handles one interaction, for example `src/Adapter/Http/Action/Api/V1/Auth/RegisterUserAction.php`, with one public `handle(Request $request, ...routeArguments)` method returning a JSendResponse or another suitable Response. Constructor injection is expected. Use the corresponding Responder under `Adapter/Http/Responder/Api/V1/Auth`, rooted in the host's `src/` or `app/`. Group Actions and Responders by transport and URL group; `V1` is a route version, not a middleware or service namespace.

Declare route and method, authorization, validation, and OpenAPI documentation as applicable. The host router and pre-Action hooks enforce authentication, permissions, and input validation. Symfony uses `IsGranted` with its Permission voter and Fight validation attributes; other hosts can enforce equivalent attributes or native route metadata. An attribute without an enforcing hook is not a control. Check the caller's scope for the exact target before dispatch as required by [ADR 0010](../../../planning/adr/0010-permission-eligibility-and-caller-authorization.md). Target consistency and other business invariants that must hold through a write stay in the shared use case.

An Action passes validated input into the application through the command/query bus, or through the owning synchronous service for secret-bearing operations. It passes returned data to a Responder service. Responders own shape, status, headers, JSend envelopes, templates, and transformations. They do not fetch missing business data or decide policy. Use responders even for straightforward responses; share them when contracts match rather than requiring one class per Action.

Expose explicit safe Views such as `UserView`; avoid serializing raw entities. Fractal is optional when presentation needs justify it. An adequate View does not need another transformation layer. Keep HTTP JSON snake_case and object properties camelCase with explicit boundary mapping.

```php
try {
    /** @var UserView $userView */
    $userView = $this->queryBus->fetch(new GetUserById($userId));
} catch (ResourceNotFound $exception) {
    return $this->errorResponder->notFound($exception);
}

return $this->responder->createResponse($userView);
```

Here `ResourceNotFound` is `Fight\Common\Application\Error\Exception\ResourceNotFound`. It expresses deliberate
Application absence, not every generic Domain `LookupException`. Wrong identities, malformed repository results,
missing routing and unknown operational faults go to the global error handler. Use Common's opt-in safe error composition
where applicable; response data must not copy exception diagnostics.

The error responder owns public error presentation and responsibility for diagnostic logging. A shared logger/subscriber may implement that responsibility; avoid lost or duplicated logs. Debug-enabled development may expose exception details and traces. Production exposes only deliberately public-safe messages or sanitized errors. Default an arbitrary Throwable to a generic public message. Log diagnostic details and traces in both environments while redacting secrets. The project's public-safe exception classification and logging integration must be explicit.

## Security and other transports

Always account for permissions and validation, including rejection behavior, even if the TASK omitted them. Document justified exclusions, such as a generic library transport leaving authorization to its consumer. Do not invent permission strings or authorization policy from silence. Route guards in a browser are not server enforcement.

API, MCP, console, and scheduled adapters must honor the use case's contracts through their own transport conventions. Consult the applicable protocol and project implementation before choosing streaming or non-streaming behavior. Reuse architectural patterns without assuming JSend's wire representation belongs in another protocol. Protocol envelope support does not imply ownership of consumer business permissions.
