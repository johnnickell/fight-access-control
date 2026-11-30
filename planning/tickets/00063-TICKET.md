---
id: TICKET-00063
epic: EPIC-00020
title: Make release certification evidence trustworthy without repeating checks
status: ready-for-agent
---
# Make release certification evidence trustworthy without repeating checks

## Problem and Outcome

Cover audit findings #4 and #10 in [EPIC-00020](../epics/00020-EPIC.md). A maintainer should be able to trust which checkout passed certification and find the required planning evidence without running a standalone duplicate check.

## Use Cases and Contracts

- A maintainer certifies a candidate. Require a successful clean status check before checks and again before recording certification. Preserve exact HEAD verification. Refuse certification if cleanliness cannot be established. Document that certification needs a checkout with no concurrent writers.
- Certification runs one fresh Composer update and one full build even when a cached result qualifies. It records the resolved dependency versions for the candidate and points to that build's planning result. This removes the standalone planning check. Direct CI retains planning validation within the [single quality gate](../adr/0002-single-quality-gate.md).
- This is maintainer tooling and release evidence. No package Commands, Queries, Events, permissions, or domain persistence changes apply.

## Sequencing and Exclusions

Coordinate with TICKET-00062 only if the format or location of build planning evidence changes. Do not weaken certification or expand compatibility checks. No version selection, release, signing, or publication is authorized.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 537 | [TASK-00214](../tasks/00214-TASK.md) | Refuse certification when checkout cleanliness cannot be verified | ready-for-agent |
| 538 | [TASK-00215](../tasks/00215-TASK.md) | Certify one fresh build and record its resolved dependencies | ready-for-agent |
## Acceptance Evidence

- [ ] Dirty input, a failed status check, and checkout changes during certification cannot yield a clean receipt; a change to HEAD still fails certification.
- [ ] Starting with a qualifying cache entry, the candidate certificate identifies one fresh build, its resolved package versions and its planning result. Direct CI still validates planning.
