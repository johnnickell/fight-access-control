# AccessControl Permission matrix for v1

This records the maintainer's approved Permission baseline for [TASK-00263](tasks/archive/00263-TASK.md) and [TICKET-00065](tickets/archive/00065-TICKET.md). It describes the target, not installed policy or implemented endpoints. The [integration audit](tasks/archive/00261-TASK.md) and [Permission inventory](tasks/archive/00262-TASK.md) are the source checkpoints. Use the adoption checks below before changing code or stored authority.

## How to read the matrix

- **SA** means `ROLE_SUPER_ADMIN`; **User** means `ROLE_USER`. Defaults are explicit starter catalog entries, not implicit grants. A dash under default means no automatic grant for the listed caller. `ADMIN_SAFE` is eligible for explicit delegation; it does not grant access, enable an endpoint, or override a caller or target restriction. `SUPER_ADMIN_ONLY` is reserved for human Super Admins and is not available to Agents.
- **HTTP** means planned host HTTP exposure where the operation is offered; see the [starter API baseline](starter-api-and-adapters.md) for routes and wire decisions. **MCP** means an individually registerable AccessControl tool for an authorized Agent. **CLI** means an operation in the agreed v1 local operator suite; those CLI entry points establish their own authority and do not borrow an application User's grant. An exposure listed here is a design target, not proof that it exists today.
- Check the actual caller, operation, and exact target or scope in each entry path. Keep the same Permission when HTTP and MCP expose the same operation and scope. Follow [ADR 0010](adr/0010-permission-eligibility-and-caller-authorization.md) for request-time admission and preserve separate business-state, credential, and transaction checks.

## Human accounts, sessions, Roles, and audit

| Operation | Permission | Tier | Starter default | Caller, scope, and surface |
| --- | --- | --- | --- | --- |
| View own profile | `READ_PROFILE` | `ADMIN_SAFE` | User | Signed-in User, own profile only; HTTP. |
| Change own email or password | `UPDATE_PROFILE` | `ADMIN_SAFE` | User | Signed-in User, own account only; HTTP. Keep current-password verification and email ownership/confirmation checks. |
| List or revoke own sessions | `READ_OWN_SESSIONS`, `REVOKE_OWN_SESSIONS` | `ADMIN_SAFE` | User | Signed-in User, own sessions only; HTTP. Revoke one selected session. |
| List or revoke another User's sessions | `READ_SESSIONS`, `REVOKE_SESSIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin, exact other User and selected session as applicable; HTTP. Both revoke scopes use `RevokeSession`. |
| Open Users directory or read a User administratively | `READ_USERS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. The trusted local CLI User lookup is separate. |
| Invite a User | `INVITE_USERS` | `ADMIN_SAFE` | SA; not User | Delegable to an authorized User or explicitly authorized Agent; HTTP/MCP. Ordinary invitation only, with baseline `ROLE_USER`; no elevation or application User enumeration. |
| Inspect, retry, or resend an existing pending invitation | `MANAGE_INVITATION_DELIVERY` | `ADMIN_SAFE` | SA | Delegable to an authorized User or explicitly authorized Agent; HTTP/MCP, exact pending invitation. Keep the address already on record; never return the link or token. CLI writes stay bootstrap-only. |
| Administer an existing invitation, including correcting its address | `MANAGE_USER_INVITATIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. Covers reads and delivery recovery needed for this workflow, but not access to the standalone Users page. |
| View and recover pending self-registrations | `RECOVER_USER_REGISTRATIONS` | `ADMIN_SAFE` | SA; customer service delegation is a project choice | Authorized User or explicitly authorized Agent; HTTP/MCP. Only pending self-registrations. Correct the address or issue fresh activation where eligible. No ordinary invitations, full Users directory, or credentials. |
| Enable, disable, delete, or restore a User | `ENABLE_USERS`, `DISABLE_USERS`, `DELETE_USERS`, `RESTORE_USERS` | `SUPER_ADMIN_ONLY` | SA where offered | Authorized Super Admin; HTTP. Enable/disable are existing package operations; see the protected Role rules below. |
| View or change ordinary Roles on a User | `MANAGE_USER_ROLES` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. The scoped management read includes assigned and eligible unassigned Roles. Single changes and confirmed atomic batches do not open general directories or change protected Role memberships. |
| Appoint a Super Admin | `ASSIGN_SUPER_ADMIN` | `SUPER_ADMIN_ONLY` | SA | An existing Super Admin promotes an active User with explicit confirmation. `ASSIGN_SUPER_ADMIN` is sufficient; do not also require `MANAGE_USER_ROLES`. Keep promotion separate from normal Role management in the API and UI, and separate from trusted local bootstrap. |
| Create, read, update, or delete Roles | `CREATE_ROLES`, `READ_ROLES`, `UPDATE_ROLES`, `DELETE_ROLES` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. `READ_ROLES` gates the Roles directory. `UPDATE_ROLES` covers metadata, not Permission assignments. |
| View or change a Role's Permission assignments | `MANAGE_ROLE_PERMISSIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. The scoped management read includes assigned and eligible unassigned Permissions without extra read grants. Single changes and confirmed atomic batches do not open standalone pages or edit code-defined managed grants. |
| Open Permissions directory or read a definition | `READ_PERMISSIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP. The trusted local CLI catalog lookups are separate. |
| Create or delete custom Permission definitions | `CREATE_PERMISSIONS`, `DELETE_PERMISSIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; HTTP admin forms. Custom definitions are `ADMIN_SAFE` with no automatic grants. Deletion needs confirmation and refuses if any Role, Agent, or Feature still references the Permission. Managed definitions stay code-defined; no rename or tier-edit form for v1. |
| Open a dashboard | `VIEW_DASHBOARD` | Retire | None | Remove from the shared starter catalog, including Symfony, and from Agent OS. No replacement Permission for the dashboard shell or `/me`; preserve authorization on any protected operation used by the dashboard. Agent OS seed, UI route, and installed grant changes require separately authorized owner work. |
| Read audit evidence | `READ_AUDIT_LOG` | `ADMIN_SAFE` | SA; no automatic Agent grant | Authorized User or explicitly authorized Agent; HTTP/MCP. Planned bounded `ListAuditEvidence` and `ListAuditEvidenceByActor` Queries. Actor filtering uses type and ID and shows what the actor did, not actions taken against them. Unfiltered reads still obey caller scope. The package audit repository is write-only today. |

Human Users always keep `ROLE_USER`, including Super Admins. Normal application operations cannot remove `ROLE_USER` or `ROLE_SUPER_ADMIN` through a single removal or complete Role replacement. Projects still control the eligible Permissions granted to `ROLE_USER`.

Recommend one Super Admin per installation without enforcing a permanent singleton. An active Super Admin can disable another Super Admin, not themselves. A Super Admin User must already be disabled before another Super Admin can delete that User. The baseline does not add a last-admin count or concurrency guard; it does not guarantee that an active admin always remains. Bootstrap is not recovery for an existing admin who cannot sign in. Direct database edits are not a supported recovery workflow and bypass application audit.

## Agent and Feature administration

Agent soft deletion, account restoration and separate fresh issuance below are target operations, not package
capabilities. See [current Agent composition](../docs/agent-integration.md#public-composition-map) for checked-out
services, including active-predecessor rotation. The planned starter grants do not come with those services.

| Operation | Permission | Tier | Starter default | Caller, scope, and surface |
| --- | --- | --- | --- | --- |
| Read own Agent profile | `READ_AGENT_PROFILE` | `ADMIN_SAFE` | Agent | Authenticated Agent, own ID and name only; opt-in MCP. |
| Update own Agent profile | `UPDATE_AGENT_PROFILE` | `ADMIN_SAFE` | No automatic Agent grant | Authenticated Agent, own name only; opt-in MCP. |
| List or get Agents | `READ_AGENTS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP. No credential material or unrestricted operation history. |
| Provision an Agent | `PROVISION_AGENTS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP. New Agent receives only default `READ_AGENT_PROFILE`. Credential delivery follows its authorized destination, not the tool result. |
| Edit Agent metadata | `UPDATE_AGENTS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP, exact target. Today this means the Agent name. |
| Soft-delete or restore an Agent | `DELETE_AGENTS`, `RESTORE_AGENTS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP, confirmed exact target. An Agent cannot delete itself. Deletion retains its record and audit history but revokes credential authority; restoration never revives the old credential. No enable/disable operation for v1. |
| Rotate or revoke an Agent credential | `ROTATE_AGENT_CREDENTIALS`, `REVOKE_AGENT_CREDENTIALS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP, exact target. Revocation does not issue a replacement. |
| Read, grant, revoke, or replace direct Agent Permission assignments | `MANAGE_AGENT_PERMISSIONS` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP. The scoped read includes assigned and eligible unassigned Permissions and the assignment revision. Keep single changes and confirmed atomic batches. An Agent cannot change its own grants and may only grant Permissions the host explicitly allows it to delegate. Only `ADMIN_SAFE` grants are eligible. |
| Issue a fresh credential for a restored Agent | `ISSUE_AGENT_CREDENTIALS` | `ADMIN_SAFE` | SA only | Authorized User or explicitly authorized Agent; HTTP/MCP, exact restored Agent with no active credential and exact delivery destination. Return the operation ID, not the credential. Does not rotate active credentials or create Agents. |
| Check one credential operation | Permission for the originating operation | As above | As above | Status for the exact currently authorized provisioning, rotation, or fresh issuance request. No extra Permission, credentials, or cross-operation history. |
| List credential operations across Agents | `READ_AGENT_CREDENTIAL_OPERATIONS` | `SUPER_ADMIN_ONLY` | SA | Authorized Super Admin; planned bounded, secret-free list. `GetAgentOperation` reads one operation; worker lists are not admin history. |
| Create, read, update, or delete Feature flags | `CREATE_FEATURES`, `READ_FEATURES`, `UPDATE_FEATURES`, `DELETE_FEATURES` | `ADMIN_SAFE` | SA | Authorized User or explicitly authorized Agent; HTTP/MCP. Creation and rebinding may resolve the exact `permission_name` without `READ_PERMISSIONS`. Updating status or binding does not change who holds that Permission. Flag availability is separate from authorization to use the feature. |

Agent administration and Feature administration Permissions granted by default to SA are not automatically granted to Agents. Agent-to-Agent provisioning requires an explicit grant, host authorization, and audit under the initiating `AgentId`.

## Host API documentation

| Operation | Permission | Tier | Starter default | Caller, scope, and surface |
| --- | --- | --- | --- | --- |
| Read the private Swagger/OpenAPI documentation | `READ_SWAGGER` | `ADMIN_SAFE` | SA where enabled | Authorized signed-in User; HTTP. Hosts opt in by environment. This Permission grants no access to documented operations; each API Action enforces its own authorization. |

## Canonical shared Permission IDs

These are newly generated planning IDs for the 43 shared Permissions above. Use these exact IDs in the shared starter catalog; do not regenerate them at seed time. They were generated with `PermissionId::generate()`, at least 10 milliseconds apart. Retired names and host-local Permissions receive no new shared ID. Adopting these IDs must not silently replace installed authority or its references.

| Permission | Canonical ID |
| --- | --- |
| `READ_PROFILE` | `01a28480-1b9a-40e9-b7e0-fda2a7ff061e` |
| `UPDATE_PROFILE` | `01a28480-1ba9-4f71-9842-c3ad8106cb19` |
| `READ_OWN_SESSIONS` | `01a28480-1bb7-4530-a87d-421a5d8eae3b` |
| `REVOKE_OWN_SESSIONS` | `01a28480-1bc5-402e-99f6-c3a5c6335884` |
| `READ_SESSIONS` | `01a28480-1bd5-437e-8073-7c87a9d36761` |
| `REVOKE_SESSIONS` | `01a28480-1be3-4ee9-8dc1-2332f5e281a7` |
| `READ_USERS` | `01a28480-1bf2-4233-bbc9-22e64d7d0c66` |
| `INVITE_USERS` | `01a28480-1c01-4342-a261-6b16a5a019d8` |
| `MANAGE_INVITATION_DELIVERY` | `01a28480-1c10-42e6-b1c2-8b5bb62f3f7c` |
| `MANAGE_USER_INVITATIONS` | `01a28480-1c1d-4677-a29c-3f73b00275a1` |
| `RECOVER_USER_REGISTRATIONS` | `01a28480-1c2b-4c10-bcf8-93b033081d2b` |
| `ENABLE_USERS` | `01a28480-1c38-4a59-beff-05bb9993d085` |
| `DISABLE_USERS` | `01a28480-1c47-4cbf-a9f7-e05cc3c8a200` |
| `DELETE_USERS` | `01a28480-1c55-4f47-8954-32bec1e351bb` |
| `RESTORE_USERS` | `01a28480-1c63-4f48-aaf9-10463e5bb4a9` |
| `MANAGE_USER_ROLES` | `01a28480-1c70-40f4-8303-05b03d1eeb21` |
| `ASSIGN_SUPER_ADMIN` | `01a28480-1c7f-4def-8543-195bf75abdbc` |
| `CREATE_ROLES` | `01a28480-1c8c-4701-849a-9ef9407528c1` |
| `READ_ROLES` | `01a28480-1c9b-431f-af68-72c02daa1510` |
| `UPDATE_ROLES` | `01a28480-1ca9-43f1-b30f-fc5d126ada10` |
| `DELETE_ROLES` | `01a28480-1cb7-4b33-b7c1-ae8852d39a36` |
| `MANAGE_ROLE_PERMISSIONS` | `01a28480-1cc6-4bf1-b65f-0aa154eac0fc` |
| `READ_PERMISSIONS` | `01a28480-1cd3-4f81-9925-01e82855001c` |
| `CREATE_PERMISSIONS` | `01a28480-1ce1-4fea-8bf8-20acf141c724` |
| `DELETE_PERMISSIONS` | `01a28480-1cef-4f33-b3e5-e3bc47099391` |
| `READ_AUDIT_LOG` | `01a28480-1cfb-418e-99ee-b2a28b7800da` |
| `READ_AGENT_PROFILE` | `01a28480-1d08-4558-85c5-7deeaa6d2e52` |
| `UPDATE_AGENT_PROFILE` | `01a28480-1d17-482b-a536-ed36393d57b5` |
| `READ_AGENTS` | `01a28480-1d28-454f-811d-f355bde3fc75` |
| `PROVISION_AGENTS` | `01a28480-1d37-4f28-85e2-208ae040cde5` |
| `UPDATE_AGENTS` | `01a28480-1d44-448f-8dcc-b0c3c004a86b` |
| `DELETE_AGENTS` | `01a28480-1d52-4e17-8cd9-a06770749aac` |
| `RESTORE_AGENTS` | `01a28480-1d60-4608-be34-9bb32e7e0d45` |
| `ROTATE_AGENT_CREDENTIALS` | `01a28480-1d6f-4892-a876-b7f4e0239e91` |
| `REVOKE_AGENT_CREDENTIALS` | `01a28480-1d7f-4be0-8266-ce24e5473246` |
| `MANAGE_AGENT_PERMISSIONS` | `01a28480-1d8e-46a9-b71c-e718adf7238a` |
| `READ_AGENT_CREDENTIAL_OPERATIONS` | `01a28480-1d9d-40bf-8214-e0a77d84fa7c` |
| `CREATE_FEATURES` | `01a28480-1daf-4f95-a88e-d76972048dcc` |
| `READ_FEATURES` | `01a28480-1dbc-4fdd-95cf-ae4d4876ba1e` |
| `UPDATE_FEATURES` | `01a28480-1dc9-493a-a9bb-0ed51d8d0246` |
| `DELETE_FEATURES` | `01a28480-1dd6-4d1b-9612-a44aea4f3363` |
| `READ_SWAGGER` | `01a28490-9e28-4aef-b220-315f03634b74` |
| `ISSUE_AGENT_CREDENTIALS` | `01a284c3-ccb1-44fc-a8dc-22f171a74467` |

## Canonical shared Role IDs

Use these fixed IDs for the two shared managed Roles. They were generated with `RoleId::generate()` 15 milliseconds apart. Each project still controls the Roles' configured grant lists.

| Role | Canonical ID |
| --- | --- |
| `ROLE_USER` | `01a28481-71bf-4168-845c-bf7bb600787a` |
| `ROLE_SUPER_ADMIN` | `01a28481-71ce-4759-bd1c-e3827804f857` |

## Operations with no new managed Permission

- Public sign-in, self-registration, activation, and forgotten-password recovery keep their existing authentication, credential, rate-limit, and eligibility checks. No operator password-reset retry/resend Permission or MCP tool for v1. Background reset delivery keeps its automatic retries.
- Current-session refresh and sign-out use the current session credential. They are not the operation that revokes a selected session. Signed-in `/me` exposes the caller's own Roles and Permissions for UI presentation, not API authorization; `READ_PROFILE` gates the separate profile view. Email-change confirmation uses the single-use credential rather than an existing login.
- Delivery workers, expiry, cleanup, and similar background work use narrow system authorization, not a borrowed User Role. Project-specific MCP tools, resources, and other capabilities use project-defined Permissions, not a blanket MCP Permission.
- Each project defines managed Permissions, managed Roles, and their explicit grant lists in version-controlled configuration. Managed-policy preview/apply is a local operator operation, not an Agent tool. The custom Permission create/delete forms are separate. For example, a custom `TEST_NEW_DASHBOARD` Permission can unlock a Feature in `preview` without a code-level check for that exact name. Callers still need the endpoint's normal Permission.

## v1 CLI and MCP exposure

Before the initial `1.0.0` tag, include the atomic package `BootstrapSuperAdmin` operation and qualify all 16 shared CLI commands in Symfony (`bin/console`), including `access:bootstrap:admin` wired to that operation. Also settle and document which parts of the bootstrap contract consumers can rely on under [ADR 0012](adr/0012-v1-compatibility-contract.md). Do not tag while that public promise is unresolved; uncertainty about compatibility does not waive inclusion or Symfony qualification. See the [release boundary](starter-api-and-adapters.md#v1-decisions-and-adoption) for separate downstream adoption.

The shared local CLI uses the host's native launcher. Slim targets `bin/console`, Laravel uses `bin/artisan`, Yii has `bin/console`, and CodeIgniter should adopt a thin `bin/spark` wrapper. The shared command names are:

| Area | Commands |
| --- | --- |
| Bootstrap | `access:bootstrap:admin` |
| User | `access:user:get <id>`, `access:user:lookup <email>`, `access:user:roles <id>`, `access:user:permissions <id>` |
| Role | `access:role:get <id>`, `access:role:lookup <name>`, `access:role:permissions <id>` |
| Permission | `access:permission:get <id>`, `access:permission:lookup <name>` |
| Invitation | `access:invitation:get <user-id>`, `access:invitation:retry <user-id>`, `access:invitation:resend <user-id>` |
| Managed policy | `access:managed:sync` (preview), or `access:managed:sync --apply` (apply the code-defined catalog) |
| Feature deployment | `access:feature:provision`, `access:feature:validate` |

The bootstrap Command atomically commits the pending User, both Role memberships, activation grant, and bootstrap evidence. It needs no pre-existing application login. A committed bootstrap permanently closes the operation for that installation, even if activation or delivery never completes. The [bootstrap decision](starter-api-and-adapters.md#bootstrap-reviewer-walkthrough) explains what this supersedes. Concurrent attempts cannot both commit. Bootstrap evidence is required even when optional audit is off. A known rollback permits a rerun; an uncertain CLI error gives the original User ID and warns that the write may have committed. `GetUserById` and `FindInvitationDeliveryStatus` show current User and delivery state, not a historical receipt or proof of rollback. Bootstrap-only retry/resend is bound to the exact invitation. After a recorded permanent delivery failure, allow replacing that bootstrap invitation before expiry, revoking its predecessor without changing the User, address, or Roles. The lookup may also show status for ordinary invitations. `access:user:permissions` lists assigned Permissions once, not an access verdict or Role breakdown. Anyone with access to the host's trusted AccessControl CLI can apply managed sync; `--apply` expresses intent and repeating unchanged input does not write. Agent administration CLI is deferred.

`access:feature:provision` creates only missing code-declared flags as `off`, using the project's configured default Permission. `access:feature:validate` checks the candidate against the target catalog without writing; missing flags or broken bindings exit nonzero, but a valid `off` flag passes. Projects can run either command independently during deploy setup. Qualify both in Symfony for v1. Neither has an HTTP or MCP surface.

AccessControl owns the following shared `McpTool` implementations; hosts decide which to register. These are tool names for the v1 design. Only `agent.profile.read` and `agent.profile.update` are packaged today; see the [current composition](../docs/agent-profile-tools.md).

| Area | Tool names |
| --- | --- |
| Own Agent profile | `agent.profile.read`, `agent.profile.update` |
| Agent administration | `agent.list`, `agent.get`, `agent.provision`, `agent.provision.status`, `agent.update`, `agent.delete`, `agent.restore`, `agent.credentials.rotate`, `agent.credentials.rotation_status`, `agent.credentials.revoke`, `agent.credentials.issue` |
| Agent grants | `agent.permissions.list`, `agent.permissions.grant`, `agent.permissions.revoke`, `agent.permissions.replace` |
| Invitations and registration | `user.invite`, `invitation.delivery.get`, `invitation.delivery.retry`, `invitation.delivery.resend`, `user.registration.list_pending`, `user.registration.recover` |
| Feature flags | `feature.list`, `feature.get`, `feature.create`, `feature.status.set`, `feature.permission.set`, `feature.delete` |
| Audit | `audit.list` with optional paired `actor_type` and `actor_id`. Paginate, restrict the read to the caller's authorized scope, and require explicit authority for installation-wide access. |

Register tools individually. A host can register the approved set for testing, but must document how to omit each tool. Omission blocks both discovery and invocation; registration itself grants no Permission. Symfony must verify the approved tool set before tagging `1.0.0`: positive use, denial without grant or exact-target access, omitted-tool behavior, and actor attribution for audited writes. Roll out and test locally in the other starters and Fight Agent OS where possible before tagging; report gaps without claiming unverified support. Starter development tags follow separately. The [v1 compatibility ADR](adr/0012-v1-compatibility-contract.md) and [release procedure](../docs/releasing.md) still govern support and tagging.

## Identity, audit, and adoption checks

- Use [typed Permission IDs](../src/Domain/AccessControl/Permission/PermissionId.php) and [Role IDs](../src/Domain/AccessControl/Role/RoleId.php). Generate static IDs once with `PermissionId::generate()` or `RoleId::generate()` and commit the strings. Use the same IDs for shared definitions in all starters. Projects generate and store IDs for their own definitions. Never regenerate during seeding or sync. Adopting the shared IDs in an existing installation needs an explicit migration that preserves grants and references; sync must not silently swap identities or strip grants on tier changes.
- Enable [durable audit](../docs/audit-evidence.md) by default for administrative changes in the five starters and Fight Agent OS. Audit remains optional for other package consumers. Audit writes join the mutation transaction; configured storage failure aborts it. Keep actual User or Agent attribution and do not log credentials. Bootstrap outcome evidence is required independently of optional audit. Do not audit every read.
- Add `AgentId` support where the agreed Agent entry cannot yet retain the real actor, including `RecoverPendingRegistration` and Agent Permission grant, revoke, and replace. Supply the shared management-panel reads and atomic batch mutations, a scoped pending self-registration Query, bounded credential-operation and audit list Queries, and the CLI exact email/name lookup Queries. Verify current handlers, not just matching names.

### Inventory dispositions

| Observed spelling or definition | Disposition |
| --- | --- |
| `AGENT_PROFILE_READ`, `AGENT_PROFILE_UPDATE` | Rename to `READ_AGENT_PROFILE`, `UPDATE_AGENT_PROFILE`; keep scope and identity separate from the name change. |
| `DELETE_OWN_SESSIONS`, `DELETE_SESSIONS` | Rename to `REVOKE_OWN_SESSIONS`, `REVOKE_SESSIONS`; keep self and other-User scopes separate. |
| `READ_SELF_ACCOUNT` | Replace with shared `READ_PROFILE`; align equivalent self-profile reads across hosts. |
| `ASSIGN_ROLES` | Retire from Yii's pre-alpha catalog without an alias. The checked-in policy defines it and grants it to `ROLE_SUPER_ADMIN`; no checked-in route or handler checks its name or ID. Ordinary Role assignment uses `MANAGE_USER_ROLES`; promotion uses `ASSIGN_SUPER_ADMIN`. Installed grants were not inspected. |
| `REMOVE_SUPER_ADMIN` | Retire from the Symfony and Agent OS catalogs without replacement. Symfony defines it in `HumanAccountPolicy`; Agent OS defines it in its seed and managed-policy list, and its remove-Role Action explicitly documents that it does not authorize removal of `ROLE_SUPER_ADMIN`. Agent OS catalog cleanup and installed grant handling require separate authorization. |
| `CREATE_USERS`, `UPDATE_USERS` | Do not add: use `INVITE_USERS` for ordinary invitations; no generic admin User edit is agreed for v1. |
| Agent OS product Permissions | Keep local: `REGISTER_PROJECTS`, `READ_PROJECTS`, `ARCHIVE_PROJECTS`, `RESTORE_PROJECTS`, `CHANGE_PROJECT_SOURCE`, `READ_PROJECT_CHECKOUTS`, `LINK_PROJECT_CHECKOUTS`, `RELINK_PROJECT_CHECKOUTS`, `PREVIEW_PROJECT_CHECKOUTS`, `EXPLAIN_CHECKOUT_MATCH`, `DESIGNATE_PROJECT_WORKTREES`, `READ_WAYFINDER`, `CREATE_WAYFINDER_MAPS`, `CREATE_WAYFINDER_TICKETS`, `GENERATE_REFERENCE_IDS`, `READ_INSTALLATION_INFORMATION`. `READ_SWAGGER` moves to the shared catalog as `ADMIN_SAFE`; do not widen existing grants implicitly. |
| Agent OS log Permissions | Keep local as-is: `READ_LOGS`, `EXPORT_LOGS`, `DOWNLOAD_LOG_ARCHIVES`, `RESTORE_LOG_ARCHIVES`. Not shared and not marked for retirement. `READ_AUDIT_LOG` is a separate Permission for administrative audit evidence. |

Keep the other shared spellings shown in the matrix; the tier and default columns describe the target, not existing allocations. The [inventory](tasks/archive/00262-TASK.md) has 82 definition rows, plus four Slim name-only runtime grants. Use the following owner-specific dispositions with the spelling table above:

| Owner / rows | Adoption differences to resolve |
| --- | --- |
| AccessControl / 2 | Rename both Agent profile Permissions without adding project UUIDs to the package. Verify both tool registration and invocation checks. |
| Slim / 5 | Align own-session names and use the shared identities and tiers for all five definitions. The four separate name-only grants for Role creation, rename, deletion and Permission membership map to the corresponding managed definitions; verify each Action before retiring the name-only path. |
| Symfony / 20 | Retire dashboard and Super Admin removal grants; align both session revoke names. Give ordinary invitation the agreed `ADMIN_SAFE` tier without granting it to `ROLE_USER`. Separate delivery status/retry/resend from directory reads and address correction. |
| Laravel / 4 | Reconcile both session Permissions from both seed paths, one with fixed IDs and one generating IDs at seed time. Use one shared catalog definition per Permission and stop generating managed IDs at seed time. |
| Yii / 2 | Retire the assignment grant without an alias. Keep ordinary invitation `ADMIN_SAFE`; verify entry admission independently of the old bootstrap-only Role definition. |
| CodeIgniter / 7 | Align the self-account and own-session revoke names. Move `READ_USERS`, `ENABLE_USERS`, `DISABLE_USERS`, and `RESTORE_USERS` from local `ADMIN_SAFE` definitions to shared `SUPER_ADMIN_ONLY` definitions; do not carry wider eligibility forward. |
| Agent OS / 42 | Retire dashboard and Super Admin removal grants, align session revoke names and the ordinary invitation tier, and separate invitation delivery from directory/correction access. Preserve project and log Permissions as local. Verify UI checks independently of server checks. |

These are planning dispositions, not evidence of deployed authority or parity. Before implementation, reconcile each exact caller and installed identity where retained against its owning inventory and current source. Same spelling is not proof of equivalent scope, ID, tier, or installed authority. The [release boundary](starter-api-and-adapters.md#v1-decisions-and-adoption) separates launch evidence from downstream rollout. This baseline does not authorize a migration or a release.
