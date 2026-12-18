# Current Permission tier contract

Only the current pre-v1 contract is supported under
[ADR 0011](../planning/adr/0011-pre-v1-current-contract-only.md). Consumers own persistence, composition and entry-point
authorization. The earlier v0.4.0 conversion guidance does not apply to the current package. The package supplies
no legacy row conversion or compatibility shim, and this contract does not qualify or authorize consumer adoption,
data reset or deployment.

`Permission::getTier()` and `PermissionView::getTier()` return non-null `PermissionTier`; safe arrays contain
`ADMIN_SAFE` or `SUPER_ADMIN_ONLY`. Custom `Permission::define()` creates `ADMIN_SAFE`. Managed definitions and
reconciliation retain their declared tier. A custom Permission cannot become protected or be claimed by managed
reconciliation; `getManagedTier()` is restricted to managed Permissions. Hydrators restore valid non-null tier and
ownership, never default unknown state to an eligible Permission.

## Planned shared starter catalog

Use the [v1 Permission matrix](../planning/permission-matrix.md) for the planned names, fixed Permission and Role IDs,
entry-point scope, and default grants. This is a starter and Agent OS adoption plan, not policy supplied by this package
or evidence of installed grants. A named Permission never grants access by itself. `ADMIN_SAFE` permits eligible
delegation, while `SUPER_ADMIN_ONLY` limits eligibility to the managed Super Admin Role. Changes to IDs or tiers
require explicit handling of existing references; managed sync must not silently transfer or strip grants.

The [bootstrap composition](super-admin-bootstrap.md) describes the package's once-per-installation operation and
what each trusted host CLI must enforce before adoption. The [protected Role rules](../planning/permission-matrix.md#human-accounts-sessions-roles-and-audit)
separately govern later User lifecycle operations. Retiring `REMOVE_SUPER_ADMIN` does not add a removal path or a new
last-admin guard.

## Authority and the Super Admin Role

Exactly `ROLE_SUPER_ADMIN` is reserved for the authoritative managed Role. Custom Roles cannot use that name.
`RoleRepository` maintains unique IDs and canonical names and rejects ambiguous/mismatched lookups. Only the
managed Super Admin Role can hold protected Permissions. Agents have direct `ADMIN_SAFE` Permissions, not Roles.

The consumer builder protects every custom-Role lifecycle, User Role assignment and Agent Permission command entry
point, including CLI, workers, direct bus and no-ops. Actor IDs are provenance, not authority. Last-admin safeguards,
caller/target policy and recovery belong to that builder; the retired actor-only authorization ports are not supplied.
For invitation correction and registration recovery, every consumer entry, including CLI and workers, authenticates
its actual caller and checks current operation permission and exact target before dispatch to the trusted bus.
Actor IDs and audit provenance confer no authority. The handlers do not repeat the permission check; their
business-state and writer fences remain. Separate ownership-sensitive package authorization for sessions and
email changes is unchanged. See [User lifecycle contracts](user-lifecycle-contracts.md).
A Super Admin caller cannot bypass the package's `ADMIN_SAFE` restriction for custom-Role grants or direct Agents.
Custom Role rename/remove additionally require the revision of the displayed state; see
[Role caller revisions](role-revisions.md). A fresh token bypasses neither these guards nor consumer authorization.

## Repository fences

`RoleRepository::validateCustomPermissionGrant()` checks the exact authoritative Permission identity and tier,
including no-op grants, under a transaction-duration reference/tier fence. Custom Role `add()`/`replace()` reject
missing or protected membership. `AgentRepository::validatePermissionAssignments()` and
`replacePermissionAssignments()` enforce the same rules for the complete Agent assignment set. Share these fences
with managed tier changes; a preflight read alone cannot qualify concurrency safety.

Managed policy preview rejects invalid protected membership and reports forbidden assignments on promotion.
Apply rechecks inside its transaction. To promote a managed Permission, first remove custom-Role/Agent and ordinary
managed-Role memberships while it is `ADMIN_SAFE`. Promotion does not strip memberships. `PermissionRepository::replace()`
compares the expected state and atomically rejects promotion while forbidden references remain. Managed Role writers
admit protected membership only for the authoritative managed Super Admin Role. A failed apply rolls back all policy
writes and publishes only failure evidence.

`ManagedPolicyPlanner` requires the Agent repository for authoritative direct membership checks during promotion
and omission/removal planning. Preview and apply use the same eligibility rules on unchanged state; preview is only
a read-only snapshot, never a reservation. Final removal retains expected-state and Role/Agent/Feature reference
validation through the shared transaction. See [managed-policy composition](operation-outcomes.md#managed-policy-composition)
for current wiring, rollback and outcome handling. Consumer repositories must qualify these fences with real
independent writer races; modeled package tests are not PostgreSQL qualification.
The managed Super Admin Role can be assigned to a pending User for bootstrap; only active Users authenticate.
Assignments/removals preserve expected revisions, reference checks, desired-state no-ops and post-commit events.
The unreleased [Role and User membership contracts](role-membership-contracts.md) distinguish deliberate absence,
rule refusal, failed caller expectations and state conflicts from wrong identities and unknown internal faults.
Role Permission no-ops also fence the complete Role snapshot without writing. Their
[optional audit storage](role-membership-contracts.md#optional-role-permission-audit-composition) does not change
eligibility or add an audit-only permission check: existing allowed revocations, including removal of an existing
protected membership, remain allowed. Meaningful enabled evidence describes the Role relationship, not a Permission
mutation; no-change retains its fences without evidence.
