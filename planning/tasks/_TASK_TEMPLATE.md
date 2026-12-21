---
id: TASK-NNNNN
order: N
ticket: TICKET-NNNNN
title: Brief executable slice
status: ready-for-agent
blocked_by:
---
# Leave `ticket` empty only for a standalone bug or chore, and add `kind: bug` or `kind: chore`.
# A supplied `ticket` must identify a live or archived TICKET record.

# Brief executable slice
## What to Build
Describe one independently verifiable vertical slice.
## Acceptance Criteria
- [ ] State observable behavior and the proving seam.
## Verification
- Name the focused checks that prove the acceptance criteria.
- Name the applicable [verification gate](../../docs/engineering/standards/Testing.md#gate-boundaries).
  Do not duplicate planning validation when `./bin/build` already runs it.
