# v0.12.0 release and integration overview

**Published on 2026-12-12 (UTC).** This is a breaking pre-v1 minor from `develop`, compared with the
[v0.11.1](release-0.11.1.md) patch. PHP 8.5+ and Fight Common `^1.5.1` are unchanged.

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

Independent Review and QA accepted the release candidate. The [release merge](https://github.com/johnnickell/fight-access-control/pull/353)
was freshly certified at `3802c3c34b94b5eb8ad74fe2140d2e35f65698c6`. The signed tag, [immutable GitHub release](https://github.com/johnnickell/fight-access-control/releases/tag/v0.12.0)
and its attestation were verified. [Packagist](https://packagist.org/packages/johnnickell/fight-access-control#v0.12.0) source
and archive references match that commit. The tagged overview preserves the preparation checkpoint; this checkout
records what was verified after publication.

Consumer installation was not tested. Before adoption, verify the host's HTTP error mapping, exact Role response
token and stale dispatch handling, transaction and storage behavior, browser cookie handling, and emitted OpenAPI
schemas where composed. Package tests do not qualify a host's database, HTTP routes, Command bus or deployment.
