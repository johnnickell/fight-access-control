# Qualify AccessControl against the shared PHP rules

Use this guide on demand to qualify a PHP contract against [PHP](standards/PHP.md),
[Architecture](standards/Architecture.md) and [Naming](standards/Naming.md). Repeat the worked trace at the
candidate under review; sample judgments do not certify later revisions.

## Run the package checks

From the selected checkout, record `git rev-parse HEAD` and `git status --short`. Use the
[local PHP wrappers](LOCAL_TOOLING.md#focused-php-commands) and follow [Testing](standards/Testing.md#gate-boundaries)
for full-gate selection and proof. For contract questions, inspect the relevant evidence rather than rerunning
all checks:

- [Deptrac's collector map](../../deptrac.yaml) covers `src/`. It does not grant the Architecture rule's
  general Application allowance for PSR interfaces. A clean result is not proof of namespace order or semantic ownership.
- [Inventory](contract-inventory.md) proves structural agreement, not a caller's behavior. The normal PHPStan
  pass analyzes `src/` and `openapi/`, not tests or scripts. [Type fixtures](../type-contracts.md) check exact
  positive types and expected-negative diagnostics, not every caller.
- Use [coverage reports](standards/Testing.md#test-quality-and-suite-balance) for actual line and category
  evidence. A declaration-only interface can have zero executable lines; inspect its contract and callers.

For focused verification after preparation, select the six sampled test files directly. This bounds discovery to those files. `--no-coverage` runs the sample without collecting or replacing full-gate coverage evidence.

```sh
./bin/phpunit --no-coverage \
  tests/Domain/AccessControl/User/RegisterUserTest.php \
  tests/Application/AccessControl/User/CommandHandler/RegisterUserHandlerTest.php \
  tests/Application/AccessControl/User/CommandHandler/UserLifecycleDispatchTest.php \
  tests/Application/AccessControl/User/CommandHandler/RegistrationCreationContractTest.php \
  tests/Adapter/Middleware/Psr15/PermissionMiddlewareTest.php \
  tests/Adapter/Mcp/Tool/Agent/AgentProfileToolsTest.php
```

Expect tests to execute successfully, not just the command to launch. A failed command or unavailable tool
leaves its claim unverified.

### Safe red check

After the runtime and dependencies are ready, use a temporary stdin-only variant of the public Clock declaration. Removing strict types is a formatting/convention example; the PHP is not executed and no checkout file is edited. Run the two commands separately and record each exit. The first should pass; the second should report missing `declare(strict_types=1)` and exit nonzero. A runtime/setup failure is not the expected red. Confirm `git status --short` is unchanged.

```sh
./bin/phpcs src/Application/AccessControl/Timing/Service/Clock.php
awk '$0 != "declare(strict_types=1);"' src/Application/AccessControl/Timing/Service/Clock.php |
  ./bin/phpcs --stdin-path=src/Application/AccessControl/Timing/Service/Clock.php -
```

## Trace the registered User command

1. **Entry and message.** The [registration guide](../user-registration.md#messages-admission-and-configuration) requires the consumer to admit the operation, create the stable `UserId` at entry and supply it to [`RegisterUser`](../../src/Domain/AccessControl/User/Command/RegisterUser.php) with the Common `EmailAddress`. The command has private readonly state/getters and hydrates only `user_id` and `email`, using the imported Common `email()` helper. No caller Role, actor or raw credential is accepted. [`RegisterUserTest`](../../tests/Domain/AccessControl/User/RegisterUserTest.php) checks round-trip and rejected inputs.
2. **Registration and dispatch.** [`RegisterUserHandler`](../../src/Application/AccessControl/User/CommandHandler/RegisterUserHandler.php) implements Common `CommandHandler`; `commandRegistration()` returns `RegisterUser::class` and the flat local payload annotation matches. In [`LifecycleDispatchFixture`](../../tests/Application/AccessControl/User/CommandHandler/LifecycleDispatchFixture.php), follow `registerHandler($this->handler::commandRegistration(), $this->handler)` into the Common router and bus. [`UserLifecycleDispatchTest`](../../tests/Application/AccessControl/User/CommandHandler/UserLifecycleDispatchTest.php) round-trips a real message and dispatches it once for the `register` case. This is real bus routing with modeled persistence, not a default package route or consumer entry.
3. **Rules and effects.** The handler takes a time from the injected Clock, then owns one Common `TransactionalUnitOfWork` callback. It resolves the configured Roles inside it (Super Admin is not a registration default), asks [`User`](../../src/Domain/AccessControl/User/User.php) to create the pending aggregate and assign Roles, and calls [`UserRepository::addWithRoleAssignments()`](../../src/Domain/AccessControl/User/UserRepository.php). That contract puts canonical email uniqueness and complete Role-reference validation/fencing at authoritative persistence, not in preflight or transport policy. The handler also writes the registration-origin activation grant and encrypted delivery, and optional audit, before the same commit. This is CQRS over current-state persistence, not event sourcing; `GetUserByIdHandler` is the separate read path.
4. **Result and failure.** The handler returns void and publishes `UserRegistered` after confirmed commit. The modeled contract tests check Role references, rollback, safe failure notification and original error propagation. A post-commit publication fault is not rollback, and pending registration is not delivery or activation. Inspect [`RegisterUserHandlerTest`](../../tests/Application/AccessControl/User/CommandHandler/RegisterUserHandlerTest.php), [`RegistrationCreationContractTest`](../../tests/Application/AccessControl/User/CommandHandler/RegistrationCreationContractTest.php) and [`RegistrationJourneyTest`](../../tests/Application/AccessControl/User/CommandHandler/RegistrationJourneyTest.php). Real consumer uniqueness, shared connections and transaction-duration locks are **unverified** by these tests.

## Record the judgment and the follow-up

Use **aligned**, **gap**, **scoped exception** or **unverified** at the inspected revision. A local convention that differs from the shared target is not a reason to move a public class in a qualification change.

| Rule | Sample judgment and repeatable inspection |
| --- | --- |
| Domain placement and contracts | **Aligned.** Open `src/Domain/AccessControl/User`: `User`, `UserId`, `PasswordHash` and the `UserRepository` port sit beside their `Command`, `Query`, `Event` and `Exception` families. `User` has private state, readonly identity/time and named accessors; state changes through behavior such as `assignRole()`. Its extensibility is the profile's **scoped exception** to final by default. Inspect `RegisterUser::fromArray()` for `use function ...\email`; keep `User`'s typed `HashSet::of()` under the [qualified helper rule](standards/PHP.md#fight-common-domain-helpers), not a lossy substitution. |
| Application placement, state and clock | **Scoped exception** to shared context/responsibility/aggregate order: the local target deliberately mirrors context/aggregate/`CommandHandler`, e.g. `AccessControl/User/CommandHandler/RegisterUserHandler.php`. The handler is final readonly with private constructor-injected repositories, generators, Clock and dispatcher. **Aligned** inward port: [`Clock::now(): DateTimeImmutable`](../../src/Application/AccessControl/Timing/Service/Clock.php) is a public Application contract, not Domain, infrastructure or a consumer-global time mechanism. Inspect injection in the handler and the mirrored [`FixedClock`](../../tests/Application/AccessControl/Timing/Service/FixedClock.php) double. `Timing/Service` is the current home; prefer a semantic capability for approved new work, not a speculative relocation. The `UserRepository`, UoW and dispatcher each have distinct responsibilities; the transaction and package invariants remain with their owners as traced above. |
| Adapter contracts and consumer HTTP | **Aligned** capability-first: [`PermissionMiddleware`](../../src/Adapter/Middleware/Psr15/PermissionMiddleware.php) implements PSR-15, receives the consumer's trusted selected action, delegates to inward [`PermissionAdmission`](../../src/Application/AccessControl/Authorization/Admission/PermissionAdmission.php), and forwards permitted work without dispatching a business command. Read its [mirrored tests](../../tests/Adapter/Middleware/Psr15/PermissionMiddlewareTest.php) and the [composition guide](../http-permission-admission.md). **Scoped exception / not applicable** for the package's User route to `handle()`, `respond()`, operation OpenAPI and framework bindings: there is no shipped registration Action, router, Responder, framework bootstrap or host console entry. The separate [`BootstrapSuperAdminHandler`](../../src/Application/AccessControl/Bootstrap/CommandHandler/BootstrapSuperAdminHandler.php) is a package use case with [modeled package proof](../../tests/Application/AccessControl/Bootstrap/CommandHandler/BootstrapSuperAdminHandlerTest.php); trusted native CLI wiring and real PostgreSQL transaction/contention proof belong to the host. `openapi/RegistrationComponents.php` is message schema metadata, not an HTTP operation. `RequiresPermission` is an available contract for protected consumer Actions, not a package registration rule. Explicitly consumer-admitted anonymous registration is not an admin/bootstrap exception. Actual consumer authorization, validation, single dispatch and ID generation are **unverified** here. |
| Package MCP surface | **Aligned** for the sampled update: inspect [`UpdateAgentProfileTool`](../../src/Adapter/Mcp/Tool/Agent/UpdateAgentProfileTool.php) and [`AgentProfileToolsTest`](../../tests/Adapter/Mcp/Tool/Agent/AgentProfileToolsTest.php). Configured MCP admission uses `RequiresAgentPermission`, denies before bus execution in the composition test, and the Tool resolves the principal, validates `name` and dispatches one synchronous `UpdateAgent` for that identity. This is an update, not ID creation, and returns MCP output rather than an HTTP response. **Gap:** its `$provider` constructor parameter/property does not name its role as clearly as `$currentAgentPrincipalProvider`. |
| Maintained PHP formatting and infrastructure | **Gap:** `git ls-files '*.php'` compared with `phpcs.xml` finds maintained PHP outside the default style paths, including `rector.php`, [`DiagramCanvas.php`](DiagramCanvas.php) and PHP diagram sources such as [`runtime-flow.php`](../codeigniter-feature-admission/runtime-flow.php). A green default PHPCS run is not full maintained-file formatting proof. `scripts/` already has PHP build evidence, planning and coverage logic; [Local Tooling](LOCAL_TOOLING.md) explains shell wrappers for host orchestration. No blanket wrapper rewrite or app scaffolding is called for. |
| Unit quality and balance | **Aligned** for the sampled handler and middleware paths. Inspect those tests for success, rejection and failed effects, not only assertions of call order. **Gap:** compare `src/Domain/AccessControl/User/Command/RegisterUser.php` with `tests/Domain/AccessControl/User/RegisterUserTest.php`. The [category manifest](../../etc/test-categories.json) lists the latter as Unit, but it sits one level above the matching `Command/` directory. Unit line coverage does not verify test placement. For numeric qualification, read the candidate's `unit.json` totals, per-file lines and expanded category counts/times; compare with the approximate 1000:100:10 guide rather than treating the ratio as a gate or using integration hits to fill Unit lines. Branch percentage is **unverified** on a normal line run; full-suite assertion quality is not established by this sample. |

Recheck sample gaps before proposing follow-up work. Qualify formatting on explicitly selected files before
expanding PHPCS; preserve category entries and Unit hits when moving tests. Public namespace and constructor
parameter changes can affect imports, container wiring and named arguments. Follow
[ADR 0011](../../planning/adr/0011-pre-v1-current-contract-only.md) for approved replacements.
