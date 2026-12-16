---
id: TICKET-00065
epic: EPIC-00022
title: Approve the shared AccessControl engineering and Permission baseline
status: ready-for-agent
---

# Approve the shared AccessControl engineering and Permission baseline

## Problem and Outcome

The five starters solve many of the same AccessControl problems differently. Some differences belong to the framework; others duplicate package behavior or leave naming, validation, admission and transaction ownership unclear. Before implementation starts, John can compare the real integrations, settle material differences, and approve one written baseline that reviewers can apply to each operation. This is an evidence, decision and documentation TICKET, not a refactor or permission change.

## Requirements

1. **Trace the current integrations.** Record the inspected revisions of AccessControl, Slim, Symfony, Laravel, Yii, CodeIgniter, Agent OS's AccessControl boundary and the relevant React Foundation surfaces. Follow real callers through wiring, policy, persistence and presentation. Inventory supported Commands, Queries and EventSubscriber policies, with adoption gaps and existing work by owner. Include supported synchronous entry points and recovery paths. Separate approved rules from observed behavior, missing evidence and legitimate differences; do not infer a preference from whichever project does it most often.
2. **Resolve and record the engineering preferences.** Use the audit to ask John only about unsettled material choices. Cover code style and naming, dependency and namespace rules, Actions, Responders, Console Commands, repository and handler placement, PHP attributes and framework equivalents, input validation and safe failure mapping, registration and dispatch, admission and audit, transaction and persistence ownership, tests, React composition, and OpenAPI/Swagger. Capture the shared rule, its rationale, examples, owner and any narrow framework exceptions. Preserve the approved PostgreSQL-first and ORM-preferred boundary, and allow native entry points such as CodeIgniter Controllers where the framework requires them. Do not retain duplicate use-case services for parity or remove a safeguard without identifying where its guarantee belongs.
3. **Review every managed Permission name.** Record its canonical identity and name, purpose, tier, operation, entry-point use, Role and Agent applicability, UI checks, current aliases or divergences, and compatibility consequences of a rename. Include names declared by the package and the projects' managed catalogs, and distinguish package vocabulary from intentional project-specific authority. Bring the full inventory to John for explicit disposition. Do not treat a rename as approval to widen a grant, change a tier, or migrate stored authority. Retain project control of eligible Permissions attached to `ROLE_USER`.
4. **Publish the approved guidance in the owning guides.** Use one authoritative reference for each shared rule. Reconcile conflicting current instructions and examples in the affected owners without rewriting historical decisions. Provide a small review checklist for each later operation: package versus host responsibility, allowed framework variation, safe authority and failure behavior, evidence expected, and guidance drift to remove. Mark v1 public contract decisions that need resolution before tagging separately from downstream changes that may follow. The [v1 compatibility ADR](../adr/0012-v1-compatibility-contract.md) and [release procedure](../../docs/releasing.md) remain authoritative unless explicitly amended through their own process.

## Security, Validation and Effects

Use source and accepted records as evidence. Distinguish test expectations from executed results. Show how ingress admission, exact target checks, invariant validation, atomic writes and safe payloads are preserved where relevant. This TICKET adds no runtime Command, Query, Event, EventSubscriber, grant or schema. Validation here means confirming the inventory against actual references and resolving conflicting guidance; later operation TASKs own runtime evidence.

## Exclusions and Sequencing

No product implementation, adapter migration, Permission rename, grant or tier change, schema or data migration, or release action. This TICKET comes before `BootstrapSuperAdmin` implementation. After the baseline is approved and the owning guidance is in place, return to the EPIC to scope `BootstrapSuperAdmin` first and use the operation inventory for the remaining TICKETs and per-operation TASKs. Existing qualified evidence is a starting point, not a reason to duplicate work or bypass current consumer checks.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 10 | [TASK-00261](../tasks/00261-TASK.md) | Trace AccessControl integrations and propose shared engineering rules | ready-for-agent |
| 11 | [TASK-00262](../tasks/00262-TASK.md) | Inventory managed AccessControl Permissions for naming review | ready-for-agent |
| 12 | [TASK-00263](../tasks/00263-TASK.md) | Record the approved AccessControl baseline in the owning guides | needs-info |
## Acceptance Evidence

- [ ] A source-linked inventory names the Commands, Queries, policies and managed Permissions examined, the revisions, and the real integration paths for all five starters, Agent OS and the relevant React Foundation surfaces. Missing evidence and existing work are explicit.
- [ ] John has approved the shared rules, canonical Permission vocabulary and intentional framework exceptions, including the disposition of every managed Permission name. No unresolved material choice is presented as an agreed standard.
- [ ] Owning guides contain or link to the agreed baseline. Conflicting current instructions are corrected or explicitly superseded, and historical decisions remain intact. The review checklist lets a maintainer distinguish shared behavior, local framework wiring and owner-approved exceptions on a concrete `BootstrapSuperAdmin` example.
- [ ] Compatibility decisions and open evidence required before v1 are listed separately from later adoption, with no claim that a release or migration is authorized. No runtime contracts or stored authority change as part of this TICKET.
