# v0.12.0 release and integration overview

**Prepared on 2026-12-11 (UTC); not yet published.** This is the next breaking pre-v1 minor from `develop`,
compared with the published [v0.11.1](release-0.11.1.md) patch. PHP 8.5+ and Fight Common `^1.5.1` are unchanged.

## Changes that require host review

| Boundary | What to change or verify |
| --- | --- |
| Password change | After admitting the current User session, map only `CurrentPasswordMismatch` to a field error without signing the User out. Missing, ineligible or lost authority still raises `AuthenticationRequired`. See [password-change outcomes](user-authentication.md#wrong-current-password-after-session-admission). |
| Custom Role Permissions | Pass the exact caller-confirmed `RoleRevision` as the fourth argument to `GrantPermissionToCustomRole` and `RevokePermissionFromCustomRole`, and send canonical `expected_revision` in serialized input. Treat `PreconditionFailed` as stale intent even for an apparent no-op. See [Role revisions](role-revisions.md) for the synchronous response rule; returning a fresh post-dispatch read can report a different writer's result. |
| Managed policy | Bind `ReconcileManagedPolicyHandler` to `ManagedPolicyUnitOfWork`. The host must sequence overlapping applies with fresh reads or roll one back, including against an empty inventory. Verify this with independent database connections; see [managed-policy composition](operation-outcomes.md#managed-policy-composition). |
| Refresh-session storage | Enforce digest uniqueness across sessions' current credentials and retained used history within the coupled User/session insert and rotation writes. A separate pre-write check is insufficient. Run the [repository conformance scenarios](user-authentication.md#user-and-session-wire-and-storage-types) against the actual storage adapter, including overlap. |

## Other integration behavior

- A losing browser refresh can report a token-free conflict. Do not clear the session on conflict alone. Wait
  for the winning response to update the cookie before retrying. A rejected write against unchanged authoritative
  state gets one fresh attempt and then `StateConflict` if it still cannot commit.
- Permission provider faults are reported as faults, not denials. Symfony clears stale authentication context on
  failure; long-running CodeIgniter hosts must use the documented [request cleanup](codeigniter-feature-admission.md#shared-authentication-and-lifetime).
- Credential expiry and delivery claims are checked against current state. Email-change expiry contention uses
  `StateConflict`; a grant that another writer already cancelled or replaced is a no-op.

See the [Changelog](../CHANGELOG.md) for the package changes. No compatibility adapter or cross-version migration
is included.

## Evidence and consumer checks

This overview documents prepared content, not release acceptance, certification, signature, registry availability,
or a consumer installation. Before adoption, verify the host's HTTP error mapping, exact Role response token and
stale dispatch handling, transaction and storage behavior, browser cookie handling, and emitted OpenAPI schemas
where composed. Package tests do not qualify a host's database, HTTP routes, Command bus or deployment.
