# v0.13.0 release and integration overview

**Published on 2026-12-21 (UTC).** This is a breaking pre-v1 minor after
[v0.12.0](release-0.12.0.md). The library still requires PHP 8.5+; the maintainer tooling now requires PHP 8.5.14
or a later stable patch on the 8.5 line.

## Before upgrading

| Boundary | What to change or verify |
| --- | --- |
| Fight Common `^2.0.0` | Use positive page and size values, a representable offset, and `ASC` or `DESC`. For PHP defaults, omit the argument or pass `null` rather than zero. Valid request and result shapes are unchanged. The active-session OpenAPI schema now sets both paging minima to `1`. See [Common 2 integration](common-v2.md) for optional adapter and host cutover checks. |
| PHP property access | Replace direct reads on the five affected classes with the [accessors listed in the Changelog](../CHANGELOG.md#0130---2026-12-20). Use `establishContext()` for a non-null PSR-15 authentication result. Coordinate caller changes with the dependency upgrade; these accessors do not change stored fields or wire payloads. |
| Activation-grant storage | Persist and hydrate the bootstrap marker explicitly, include it in complete-state comparisons, and preserve it on replacements. For a bootstrap resend, check expiry at the atomic write decision using fresh authoritative time after acquiring the write fence. If that check fails or the time is unknown, write neither generation. See [bootstrap storage and recovery](super-admin-bootstrap.md). |

## First Super Admin bootstrap

The new void `BootstrapSuperAdmin` Command is for a trusted local CLI, not HTTP, MCP, or general remote dispatch.
One guarded transaction commits the pending User, `ROLE_USER` and `ROLE_SUPER_ADMIN` memberships, activation grant,
and a permanent record that closes bootstrap. Delivery follows commit. If the outcome is uncertain, inspect the
original User and exact invitation before retrying. Bootstrap recovery requires the exact delivery ID, and replacement
is limited to recorded permanent failure before expiry. See the [host composition guide](super-admin-bootstrap.md).

## Evidence and consumer checks

Package implementation checks used modeled persistence and delivery. They do not qualify the installed Common 2
upgrade, native CLI admission, live PostgreSQL contention or lost commit acknowledgement. Before adopting bootstrap,
verify those boundaries and exact-target recovery in your own host. No host upgrade, migration, or deployment is included.

Independent Review and QA accepted the release candidate. The [release merge](https://github.com/johnnickell/fight-access-control/pull/390)
was freshly certified at `af3d08573fd7f1e3c6347c667d1df8c0023b729f`. The signed tag,
[immutable GitHub release](https://github.com/johnnickell/fight-access-control/releases/tag/v0.13.0) and its attestation
were verified. [Packagist](https://packagist.org/packages/johnnickell/fight-access-control#v0.13.0) source and archive
references match that commit. Consumer installation was not tested. The tagged overview preserves the preparation
checkpoint.
