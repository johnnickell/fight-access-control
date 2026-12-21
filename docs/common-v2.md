# Fight Common 2 integration

Starting with [v0.13.0](release-0.13.0.md), AccessControl requires `johnnickell/fight-common:^2.0.0`.
The minimum is the published [Common v2.0.0](https://github.com/johnnickell/fight-common/releases/tag/v2.0.0), source
`56cf8f590f68b73b440ca77e64dd4bc977a93e2f`. Use AccessControl's tagged docs for earlier releases.

- **Paged reads:** the six [paged Queries](paged-queries.md) now reject invalid bounds and directions when
  hydrating a request. Use positive page and size values, an offset that fits an integer, and `ASC` or `DESC`.
  For direct PHP construction, use `null` or omit the argument for Common defaults rather than using zero.
  Valid payload fields and results are unchanged. Repositories must return valid `ResultSet` bounds and counts;
  AccessControl still checks request agreement and revalidates the mutable record list before projection.
  Validate positive bounds at your entry point: the `ListActiveSessions` OpenAPI component declares a minimum
  of `1` for both `page` and `per_page`, matching PHP validation.
- **Optional adapters:** use canonical Common MCP declarations and getters. In Common 2, old MCP aliases no
  longer resolve and bootstrap no longer loads all foundation classes. Keep [ordinary safe HTTP handling](ordinary-http-failures.md)
  separate from OAuth and MCP. Enable the adapters you need explicitly; no new framework is required.
- **Your application owns cutover:** inventory literal service IDs, trusted queued/cached/native frames, and
  worker versions; canonical imports alone do not prove old saved PHP identities are absent. Qualify your
  real persistence, authority and runtime composition. Follow Common's tagged
  [upgrade guide](https://github.com/johnnickell/fight-common/blob/v2.0.0/UPGRADE.md) and
  [removal inventory](https://github.com/johnnickell/fight-common/blob/v2.0.0/docs/maintenance/v2-removal-inventory.md)
  for the features you actually run. For example, CodeIgniter HTTP admission is not CodeIgniter Queue use.
  Only hosts using affected queues, Event Sourcing or Durable Task storage own those cutover steps.

AccessControl does not ship those production stores or execute migrations. This change adds no compatibility reader,
new Capability, Permission, or persisted AccessControl contract. A green package gate does not qualify a host upgrade
or approve v1 stability guarantees.
