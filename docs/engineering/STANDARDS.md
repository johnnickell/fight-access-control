# Fight Engineering Standards

Adoption date: 2026-09-15
Baseline identity: Fight engineering baseline v1
Project binding: [AccessControl profile](../../planning/agents/project-profile.md)

The ten canonical standards below are copied into this checkout for self-contained use. Source and installed bytes were identical at initial adoption; the source remains private and its filesystem identity is intentionally not distributed.

| Standard | Source SHA-256 | Installed SHA-256 |
| --- | --- | --- |
| [Architecture](standards/Architecture.md) | `3937a128e280f93bb9eece8dea9f612f02a63fdd79bd0f7d63b41a167e190980` | `15736fc5d98c3987af8f55623db3682cbd322acf75e3d89f698cc334a6eb5778` |
| [Delivery](standards/Delivery.md) | `f846b7dbb8977d7ef195cdbd339ce91a1632691a7664455ebdd2067de4ad925e` | `b6ed7e19d2064523b4c5e32630c45dedb04196ec7f828a022b544e790a8a4afa` |
| [Frontend](standards/Frontend.md) | `236d9fae3bd94af3a22b6158953979be04c0c8e388f62d56461579d58e9eb8ec` | `236d9fae3bd94af3a22b6158953979be04c0c8e388f62d56461579d58e9eb8ec` |
| [Governance](standards/Governance.md) | `b15f5ccc7804f0c3a7745aa0d7ba9f200c24f7652e81883217ae80aa7e37b81d` | `d9843d7aaae83a74d04d1e7a4f0aa4cd17654431b6cebca119ca09f72236bdc6` |
| [HTTP](standards/HTTP.md) | `456f7161f08bdd23063bab934ba9a26fb178f0e1ad35e0d898255dd9702626c9` | `456f7161f08bdd23063bab934ba9a26fb178f0e1ad35e0d898255dd9702626c9` |
| [Naming](standards/Naming.md) | `783c67a53b62f9a1576a3a0c00a6438f1b6c40b0df84f268874689b715e74907` | `bf99eba3569eb7d0a3defc053bf209614fe41798715f29fbbbce262436f348dd` |
| [PHP](standards/PHP.md) | `b102071e4939424796e4edc20d0b46373210634189c8f024038214e0e18cf623` | `8c948208cc882f1d14db436a954187fb63c58256dca6e31c68df56708d508a2b` |
| [Planning](standards/Planning.md) | `616c8e3a793e200747a98b9b918ed921ac17708f4e08b0925a94bd04a79a1bd1` | `659a3436fb1e91a28ec35ab80c479cb18e237b58345f0bfad7eef821375be6f4` |
| [Review](standards/Review.md) | `46b53d075a5cae328391eb57d645404c3fb55bc76aee461def94aa123f04ea35` | `5b7139dce3276ac26e25ff30601ca5e136ebbfc306e3ab119d363f323c7c2c63` |
| [Testing](standards/Testing.md) | `fdab5a64ba92f406d63c28d48d6fdf800397c079c29932372746caf31f2c432f` | `da0cc24895270d25906d40992e53975194254d6978e30350767b9baa18a5260c` |

## Link transformations

The baseline AGENTS links were rewritten from `Standards/<name>.md` to `docs/engineering/standards/<name>.md`. Package facts, commands, exceptions, and adoption gaps remain in the project profile.

## Adoption gaps

This adoption does not certify all existing code against the baseline. Its compatibility scan and deferred cleanup are preserved in the ignored adoption handoff. The package boundary, container runtime, exact-coverage gate, and release-certification procedure remain project-specific bindings.

## Project deviations

### Starter integration — 2026-12-26

[Architecture](standards/Architecture.md#starter-integration) and [Review](standards/Review.md#challenge-acceptance)
distinguish host persistence from AccessControl business rules, transaction boundaries and outcomes.
Released contracts are unchanged.

### AccessControl domain glossary — TASK-00184

- **Rule:** The single root [GLOSSARY.md](../../GLOSSARY.md) contains concise AccessControl domain definitions only,
  with optional short navigation links. Do not put implementation, specifications, operating procedures, decisions,
  progress or acceptance checkpoints there. Read applicable ADRs for decisions and relevant owning guides/profile
  for aggregate responsibilities, state transitions, composition, security and consumer obligations.
- **Scope:** This replaces only the local CONTEXT-as-orientation/vocabulary convention in AGENTS, Architecture,
  Naming and Governance. All non-vocabulary requirements, inward dependencies, security/transaction/recovery rules,
  independent acceptance, runtime admission and delivery authority remain in force.
- **History:** The [historical context snapshot](https://github.com/johnnickell/fight-access-control/blob/38feee76132230152de549c46418bc41b17e9518/CONTEXT.historical.md)
  preserves checkpoints, vocabulary and relative links at its original Git path. TASK-00190 removed the working-tree
  copy; the snapshot is neither current guidance nor required orientation. TASK-00184's Work inventory identifies
  current owners by section. ADRs and planning records retain their original decisions and evidence.
- **Approval/reference:** John explicitly selected a strict domain glossary and approved the bounded migration in
  [TASK-00184](../../planning/tasks/archive/00184-TASK.md). Only local adopted guidance changes; provider resources and source
  baseline digests remain untouched. Installed Architecture, Naming and Governance digests identify the amended bytes.

### AccessControl checkout selection — TASK-00406

- **Rule:** [Delivery](standards/Delivery.md#worktree-and-resource-ownership) defaults fresh Build and Work to an
  eligible registered isolated checkout instead of asking the operator to choose. Honor explicit eligible
  selections (including main only when explicitly selected) and resume the exact existing run. Never fall back to main.
- **Scope:** AccessControl checkout selection only. Ownership checks and delivery authority are unchanged.
- **Rationale:** Let approved work start without another checkout decision while protecting main and preserving run ownership.
- **Approval/reference:** [TASK-00406](../../planning/tasks/archive/00406-TASK.md) approves the local default. The installed
  Delivery digest identifies the local text; the source digest and adoption history still describe the baseline.

### AccessControl standalone contributor proof — TASK-00264

- **Rule and scope:** [Testing](standards/Testing.md#standalone-contributor-proof) defines proof for independent
  contributor clones only. Managed TASKs still require `./bin/build` and native receipt evidence.
- **Rationale and approval:** Preserve standalone contribution without private tooling or a managed fallback,
  as approved in [TASK-00264](../../planning/tasks/00264-TASK.md). The
  [single quality gate](../../planning/adr/0002-single-quality-gate.md#amendment--standalone-contributor-proof) is unchanged.

### AccessControl run layout

- **Rule:** Use the [canonical evidence owners and run paths](LOCAL_TOOLING.md#run-evidence-and-recovery).
  Keep new isolated source and runtime in the [sibling layout](LOCAL_TOOLING.md#allocate-or-resume-isolated-work),
  not in that evidence tree.
  Do not group unrelated artifact types beneath dated top-level run folders. Relocation or cleanup still requires
  proved ownership and authorization.
- **Scope:** AccessControl TASK worktrees and their evidence only.
- **Rationale:** Keep isolated source and runtime out of the main Docker mount without moving durable workflow evidence.
- **Approval/reference:** John standardized `<repo_path>/.runs/worktrees/` on 2026-11-14. The approved
  [TASK-00251](../../planning/tasks/00251-TASK.md) changes the default for new isolated allocations only.
  Existing registrations, runtime locations and historical receipts stay in place.

### AccessControl OpenAPI contract integration tests

- **Rule:** Test the shipped OpenAPI catalog through generated-schema PHPUnit integration tests in the default suite,
  normal CI test execution, and `./bin/build`. These are public library contract tests, not tooling meta-tests;
  the shared Testing standard's exclusion of tooling tests from default builds does not apply to them. Compare
  generated schemas with owning enums and real serialized payloads, and verify intended component coverage and
  reference resolution rather than inspecting PHP source text or freezing schema counts.
- **Scope:** Package-owned `openapi/` contract verification only. Release scripts, planning validators, wrappers,
  and other tooling retain the shared exclusion. Test-only consumer document fixtures do not authorize production
  endpoints, a package-owned document, or OpenAPI dependencies in Domain/Application.
- **Coverage:** Preserve the exact `src/` statement-coverage gate. Schema-contract integration tests may use
  `CoversNothing` to avoid attributing incidental execution to Domain/Application coverage; this does not classify
  the shipped contract as tooling or exclude its tests from the normal suite.
- **Rationale:** Consumers use these distributed schemas in production. Contract drift must fail the ordinary
  library gate, not wait for optional release qualification.
- **Approval/reference:** John explicitly required main-pipeline PHPUnit integration coverage on 2026-09-28 in
  [TASK-00060](../../planning/tasks/archive/00060-TASK.md#approved-verification-amendment). That TASK owns implementation;
  recording the rule does not assert that the tests or suite wiring already exist.

## Aggregate-first architecture and dependency naming amendment — TASK-00107

- **Rule and scope:** The local [Architecture placement/dependency rules](standards/Architecture.md#accesscontrol-placement-and-dependency-rules)
  and [Naming rule](standards/Naming.md#descriptive-collaborators-and-collections), with PHP's explicit aggregate
  extensibility exception, codify the approved [EPIC-00015](../../planning/epics/archive/00015-EPIC.md) target. Domain is
  aggregate-first, Application mirrors ownership with semantic capabilities, and protocol Adapter presentation may
  group by capability/surface/aggregate. Framework mechanisms retain capability/framework homes. Properties,
  parameters and locals describe collaborators; actual collections retain plurals.
- **Supersessions:** The framework-only/no-DDD-Adapter wording in WF-035, the profile and EPIC-00014 is specialized
  for `Adapter/Mcp/{Tool,Resource,Skill}/Agent`. ADR 0001's no-Adapter boundary was already narrowly superseded by
  WF-035. ADR 0003's single AuthenticationService placement mandate is replaced by cohesive synchronous owners,
  without changing its JWT/security behavior. Original decisions and the amendment below remain history; current
  normative rules and source/follow-up distinctions are linked from the profile and ADRs.
- **Limits and rationale:** Cohesive ownership and descriptive dependencies make classes/coordination discoverable,
  not a reason for Entity-only Domain, generic contracts/helpers, one-class folders, forwarding facades or framework
  leakage. Application PSR/upstream inward contracts do not amend executable collectors by prose. Persistence remains
  consumer-owned; aggregate-oriented persistence is illustrative, not package approval. Keep exact coverage/OpenAPI
  integration, independent authorization, sensitive synchronous inputs, repository atomic capabilities/separate UoW,
  current-contract safety and all transaction/recovery/post-commit exceptions. Common owns its protocol engines,
  neutral ports and use cases; actual canonical adoption remains TASK-00110, not a guessed API/version.
- **Approval/reference:** John approved EPIC-00015's explicit policy amendments and the guidance-only
  [TASK-00107](../../planning/tasks/archive/00107-TASK.md). TASK-00108/00109 and TASK-00111–00114 own later source changes;
  no implementation conformance or independent acceptance is asserted here. Local Architecture/Naming/PHP installed
  digests identify the amended bytes; all source columns preserve their original baseline/refresh identities.
  Delivery's installed digest is also corrected to its actual unchanged bytes: the prior recorded digest already
  disagreed at TASK-00107's base, `b968b601cde4ba41775de24e4aaf6ef553a8184f`. No Delivery policy is changed. No provider
  standards, dependencies, production code or executable gate inputs other than governing guidance are rewritten.

## Owned handler payload annotation amendment — TASK-00129

John explicitly selected one supported Command/Query declaration and a flat local concrete payload annotation
inside its owning handler, with analogous Event-listener annotations. The local
[PHP rule](standards/PHP.md#handler-payload-declarations) is canonical; it supersedes a generic Command supplier
prerequisite and the prohibition on those selected owned annotations. John's subsequent disposition selects a
trusted registration map matching the handler declaration, with a focused expected-registration unit assertion
as sufficient declaration proof. Actual routing is qualified separately; rejecting deliberately inconsistent
explicit maps is not required. Neither the annotation nor fictitious native generics supplies validation. TASK-00129 owns the 37 baseline Command paths; Query, conversion-specific
Agent and Event slices retain their separate acceptance. Only PHP's installed digest changes; its source digest
retains the adopted baseline. No provider standard or executable check is weakened.

## Agent issuance caller-contract amendment — TICKET-00053

John explicitly chose void Commands and independent outcome Queries for Agent provisioning/rotation, invocable
sync or async at any time without a transport assumption. The scoped Architecture correction links
[TICKET-00053](../../planning/tickets/archive/00053-TICKET.md)/[TASK-00182](../../planning/tasks/archive/00182-TASK.md) rather than
requiring a future result-capable CommandBus. ADR 0004/profile distinguish the existing direct-service baseline from
this approved conversion; original-key recovery, execution/read authority, atomicity and safe commit/publication
outcomes remain mandatory. This supersedes returned issuance/warning requirements for the future converted callers,
not existing raw-secret restrictions or consumer broker/storage ownership. TASK-00130 separately qualifies void
Command/Query typing. Only Architecture's installed digest changes; source digests preserve the baseline. No provider
standards or executable dependency checks are changed and no conversion implementation is claimed by this amendment.

## Optional capability-first Adapter boundary — WF-035

Historical amendment, retained with its original rationale; the TASK-00107 amendment above specializes its layout
restriction for aggregate-oriented protocol presentation without broadening infrastructure authority.

- **Rule:** The [project profile](../../planning/agents/project-profile.md#package-boundary-and-contracts) is the
  authority for the approved optional `src/Adapter` integration boundary and Common-style capability-first layout.
  Domain/Application retain their DDD organization and inward dependency rules.
- **Scope:** Reusable permission/framework integration only; no blanket infrastructure/persistence or all-framework
  support approval. Existing exact coverage, applicable lifecycle evidence and independent acceptance remain required.
- **Rationale:** Share reusable transport/framework glue without duplicating permission policy across consumers or
  forcing a framework-specific structure into Domain/Application.
- **Approval/reference:** John explicitly selected `src/Adapter` inside AccessControl and Common-style capability-first
  directories in [WF-035](../../planning/wayfinder/tickets/archive/WF-035-framework-permission-adapter-ownership.md).
  This supersedes the earlier Domain/Application-only production restriction within that narrow scope, not the
  historical adoption records below. No adapters, Composer mapping or gate changes are implemented by this amendment.

## Targeted standards refresh — 2026-09-16

Planning now distinguishes unfinished, executable and attention-needed work, with truthful next-action fallbacks. Review now checks omitted states and cross-view contradictions against independent expected behavior. Only these approved clauses were applied; earlier baseline content, project bindings and exceptions remain unchanged. Installed digests above identify the resulting local documents. Source digests for the refreshed rows identify the current authoring documents; a differing installed digest reflects this selective update rather than full replacement.

## Review workflow refresh — 2026-09-26

John designated Fight Agent OS's `docs/engineering/REVIEW.md` as the new review standard. The Review source digest above identifies that file; the installed copy adapts its Adapter/transaction and full-gate references to this package's Domain/Application boundary and existing Testing policy. A single independent reviewer assesses TASK acceptance and publishes a version-3 canonical report with an `accept` or `revise` verdict; the former model-specific dual-review requirement, numeric scores, and score override no longer govern new reviews. Delivery and Testing were updated only to remove references to those retired rules. Existing scored reports remain historical evidence. This is a project-local refresh, not a claim that the older ten-document baseline was fully replaced.

## Automatic parent completion amendment — 2026-10-01

The maintainer approved [automatic parent completion](../../planning/CONVENTIONS.md#automatic-parent-completion)
as part of child completion, without another parent assessment, review, QA or confirmation. Local planning,
completion guidance and the generator now follow this rule. Child acceptance and delivery authority remain
unchanged. This is an explicit local amendment, not automatic synchronization of the remaining standards.

## Agent OS workflow alignment — 2026-10-20

Approved scope: [TASK-00081](../../planning/tasks/archive/00081-TASK.md). Compared the installed provider's Build, Next,
Work and Writing for Agents entrypoints, target-context/execution/handoff guidance, relevant quality/QA/landing
sections and installed harness access rule against this checkout's existing adoption and local amendments.
The SHA-256 of the ordered comparison manifest (each resource's SHA-256, two spaces, provider-relative path and
newline, in that order) is `810357b69de51fb0ea3e32d05cfe4faf8961952ed40246fbe69e34fc32d17861`;
the complete manifest and comparison evidence remain in the ignored TASK handoff. This identifies inspected
content, not release certification or end-to-end workflow qualification.

Selected changes: Build-default read-only routing, explicit state-specific handoffs, invocation-versus-recommendation
authority and a focused [target binding](../../planning/agents/project-profile.md#agent-os-workflow-binding).
Root/contributor/planning entrypoints now share those owners. Only Delivery's authority/runtime applicability
and Review's continuation clauses changed among the ten standards; installed digests above reflect them.
Source columns retain their earlier baseline/refresh identities, not a claim of wholesale replacement.
The provider's skills and scripts remain provider-owned and optional; no catalog, private installation paths,
global configuration or provider application assumptions are imported.

At that historical alignment checkpoint, retained unchanged: Domain/Application-only production ownership (since
narrowly amended by WF-035 and the TASK-00107 amendment above), pre-v1 current-contract policy and security
brief requirements; exact statement coverage, canonical Docker build, documentation-only evidence reuse and
hosted-check policy; OpenAPI integration-test and singular worktree-layout exceptions; independent acceptance,
behavioral QA, automatic parent completion and human-signed library-release controls. A single invocation may
delegate multiple distinct effects, but planning approval and ordinary edits do not authorize publication, and
Build's open-PR authority does not extend to merge, release, deployment or restricted disclosure.

## Test clarity and coverage amendment — 2026-11-12

John required 100% Unit-only line coverage and practical guidance for clear assertions, useful DTO tests,
tautologies, focused mutation analysis and suite balance. At that checkpoint, the gate enforced all-suite
statement coverage, not separate Unit-only line coverage. [Testing](standards/Testing.md#test-quality-and-suite-balance)
owns current enforcement and keeps the two measures separate. Root instructions added plain-language output
guidance. Product contracts and build/cache reuse rules remained in force. Installed hashes identify local
text; source/baseline hashes and historical acceptance remain provenance, not a claim of earlier adoption.
