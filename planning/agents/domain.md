# Domain and contract lookup

Use this page when tracing a domain boundary or a Fight Common dependency. It is not required intake.

- Use the [glossary](../../GLOSSARY.md) for terms and [ADRs](../adr/README.md) for decisions. Follow the
  [Architecture placement rules](../../docs/engineering/standards/Architecture.md#accesscontrol-placement-and-dependency-rules)
  and [Naming](../../docs/engineering/standards/Naming.md#descriptive-collaborators-and-collections). They describe the
  approved target; inspect current source and tests before claiming a capability is shipped or qualified.
- Use [CQRS](../../docs/engineering/standards/Architecture.md#cqrs-and-persistence),
  [repository and transaction ownership](../../docs/engineering/standards/Architecture.md#repository-capability-is-not-transaction-ownership)
  and [transaction and event ordering](../../docs/engineering/standards/Architecture.md#transactions-and-events)
  for business changes. Repositories do not own the Application unit of work; preserve actual atomic capabilities.
- Apply [ADR 0011](../adr/0011-pre-v1-current-contract-only.md) for pre-v1 current-contract policy. Do not restore
  retired APIs or historical data paths, or weaken current authorization, atomicity or recovery to remove them.

## Capability contracts

| Concern | Owning guides |
| --- | --- |
| Caller authorization and presentation | [Permission tiers](../../docs/permission-tiers.md), [HTTP admission](../../docs/http-permission-admission.md), [Prompt authorization](../../docs/agent-prompt-authorization.md) |
| Authentication and lifecycle | [User authentication](../../docs/user-authentication.md), [credential delivery](../../docs/credential-delivery.md), [expiry](../../docs/credential-expiry.md) |
| Agent composition and recovery | [Agent integration](../../docs/agent-integration.md), [current Agent contract](../../docs/agent-current-contract.md), [cohorts and writer fences](../../docs/agent-operation-cohorts.md), [restoration safety](../../docs/agent-restoration-safety.md) |
| Transactions and safe outcomes | [Operation outcomes](../../docs/operation-outcomes.md), [atomic audit and explicit optionality](../../docs/audit-evidence.md#atomicity-and-explicit-optionality), [Role revisions](../../docs/role-revisions.md) |
| Other composition | [Capability index](../../docs/capabilities.md) and [framework guides](../../docs/frameworks.md) |

Check the guide's qualification boundary. Package tests do not certify a consumer's storage, runtime,
authorization, delivery or restoration. Keep historical decisions and acceptance in their original records.

## Consumed Common contracts

Check the [Composer constraint](../../composer.json), [Common 2 integration notes](../../docs/common-v2.md) and
[adoption evidence](../tasks/archive/00110-TASK.md) before changing a consumed API. A manifest alone does not
qualify exact-minimum, ordinary or real consumer composition. Common owns neutral ports, protocol engines and
its own use cases; do not copy them or substitute deprecated bridges. A missing supplier capability holds only
the dependent work.

| AccessControl source | Common contracts and boundary |
| --- | --- |
| [UserId](../../src/Domain/AccessControl/User/UserId.php), [UserRepository](../../src/Domain/AccessControl/User/UserRepository.php) | UniqueId, EmailAddress, Pagination and ResultSet; retain repository atomic behavior. |
| [UserAuthentication](../../src/Application/AccessControl/User/Authentication/UserAuthentication.php), [TokenIssuer](../../src/Application/AccessControl/User/Authentication/TokenIssuer.php), [PasswordManagement](../../src/Application/AccessControl/User/PasswordManagement.php), [SessionLifecycle](../../src/Application/AccessControl/RefreshSession/SessionLifecycle.php), [EmailChangeConfirmation](../../src/Application/AccessControl/EmailChangeGrant/EmailChangeConfirmation.php) | PasswordHasher, PasswordValidator, TokenEncoder, TransactionalUnitOfWork and EventDispatcher; preserve synchronous sensitive inputs and actual commit ordering. |
| [GetAgentProfileTool](../../src/Adapter/Mcp/Tool/Agent/GetAgentProfileTool.php), [UpdateAgentProfileTool](../../src/Adapter/Mcp/Tool/Agent/UpdateAgentProfileTool.php) | McpTool, McpToolInfo, McpToolOutput, McpProgressReporter, ApplicationData and QueryBus/SynchronousCommandBus; dispatch existing use cases through the buses. |
| [AgentToolPermissionCatalog](../../src/Adapter/Mcp/Tool/Agent/AgentToolPermissionCatalog.php) | McpToolRegistry, McpToolAvailability and immutable McpToolInfo identity; enumeration is not request authorization. |
| [Resource catalog](../../src/Adapter/Mcp/Resource/Agent/AgentResourcePermissionCatalog.php), [Resource availability](../../src/Adapter/Mcp/Resource/Agent/AgentResourceAvailability.php) | McpReadableResourceProvider, McpResourceInfo, McpResourceAvailability and StrictJson; retain identity and independent read admission. |
| [Skill catalog](../../src/Adapter/Mcp/Skill/Agent/AgentSkillPermissionCatalog.php), [Skill availability](../../src/Adapter/Mcp/Skill/Agent/AgentSkillAvailability.php) | McpSkillRevision, McpSkillAvailability and StrictJson; preserve independent family admission and revision binding. |
