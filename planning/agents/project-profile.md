# Fight AccessControl project profile

Use the relevant section when you need an AccessControl-specific binding or exception. Ordinary work starts
with [AGENTS.md](../../AGENTS.md), the selected record, current source and the relevant local standards.

## Agent OS workflow binding

Fight Agent OS and Pi are optional. Without them, use the same local standards and repository commands for
implementation, independent assessment and delivery. For checkout selection and effect limits, follow
[Delivery](../../docs/engineering/standards/Delivery.md). Use the [stage routes](../CONVENTIONS.md#workflow-continuations)
for continuations. A recommendation is not an invocation.

When Agent OS Build is explicitly invoked, Agent OS owns its skill discovery, worker bindings and repair
mechanics. Apply its independent Standards and Spec review assignments and applicable QA within that workflow.
The local [Review standard](../../docs/engineering/standards/Review.md) requires independent acceptance but does
not prescribe worker count, models or tooling. Neither rule replaces the other. Apply AccessControl's scope,
commands, gates and evidence paths to the delegated stages, not the provider application's requirements.

## Integrated delivery and resource retirement

For authorized TASK publication, AccessControl targets `develop`. Land verifies the live default, exact subject
PR (repository, branch, base, full head and state) and remote ref before publication or continuation, then reads
back the outcome. Stale `origin/HEAD`, a similar title or an old `pr` field is not proof. If the live default,
policy or PR disagree or cannot be read, hold publication for the owner; do not retarget or create a replacement.

Use [planning closeout](../CONVENTIONS.md#publication-closeout) after independent acceptance and applicable QA.
Apply [automatic parent completion](../CONVENTIONS.md#automatic-parent-completion) in the same operation.
Verify eligible scoped retirement under [local tooling](../../docs/engineering/LOCAL_TOOLING.md#retire-docker-before-source)
and, with Agent OS, its owning Land procedure. Preserve open-PR remote heads, active or shared resources,
durable data, independent reports and historical evidence. Record publish, documentation sync and cleanup
outcomes separately; a cleanup hold does not undo publication. Human merge, signed release and deployment
remain separate effects under [Delivery](../../docs/engineering/standards/Delivery.md).

## Evidence and resume

Use the [canonical run paths and recovery rules](../../docs/engineering/LOCAL_TOOLING.md#run-evidence-and-recovery)
for Work/Land evidence and independent reports. Resolve canonical main from Git metadata; don't copy or move
history into a linked checkout. Resume only the original run and unfinished authorized effects. Match the
repository, TASK, checkout identity, branch, full base/head and tree to the prior evidence. Missing, stale or
contradictory proof holds only the dependent action. Verify uncertain external effects before retrying them.

Use the local [Review report contract](../../docs/engineering/standards/Review.md#durable-handoff) and the
applicable QA contract. Instruction/routing changes can require behavioral QA even without UI. A command pass
or worker exit is not acceptance. Publish only sanitized evidence; a private path is not published proof.

## Package boundary and contracts

The [Architecture rules](../../docs/engineering/standards/Architecture.md#accesscontrol-placement-and-dependency-rules)
own the approved aggregate-first Domain/Application core and the narrow opt-in Adapter boundary, including
capability-first framework mechanisms and aggregate-oriented MCP presentation. This is a target, not proof
that every shipped path conforms. Consumers retain production persistence and actual runtime qualification.
Use the [domain and contract lookup](domain.md) for current owners and check the relevant source. AccessControl
aggregate entities remain extensible under [PHP](../../docs/engineering/standards/PHP.md); use `final readonly`
for immutable DTOs, handlers and services where extension is not part of the contract.

## Tests and delivery

Use the isolated PHP package runtime via `./bin/*`; package-only work does not need a webserver, database,
shared ingress or provider enrollment. [Local tooling](../../docs/engineering/LOCAL_TOOLING.md) owns runtime,
cache and cleanup. [Testing](../../docs/engineering/standards/Testing.md) owns `./bin/build`, documentation-only
evidence reuse and hosted-check policy. Run scoped planning and documentation checks under the owning rules.

Default PHPStan analyzes production `src/` and shipped `openapi/` only, not `tests/` or `scripts/` directly or
through another pass. [Production type-contract fixtures](../../docs/type-contracts.md) remain required. Keep
exact statement coverage, Unit-only coverage and shipped OpenAPI integration in the product gate. The narrow
[CI4 Feature verification exception](../../docs/codeigniter-feature-admission.md#current-verification-boundary--task-00168-amendment)
replaces the affected bootstrapped Feature tests with isolated package proof without coverage exclusions.
Consumers still qualify native Feature journeys; the [CI4 Permission evidence](../../docs/codeigniter-permission-admission.md#current-verification-boundary)
is separate. Follow the [release runbook](../../docs/releasing.md) only for separately authorized release work.
