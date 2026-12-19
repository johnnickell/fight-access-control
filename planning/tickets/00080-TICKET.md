---
id: TICKET-00080
epic: EPIC-00022
title: Select and qualify private Mercure notification flows
status: needs-triage
---

# Select and qualify private Mercure notification flows

## Outcome

Where a use case needs live updates, authorized viewers learn about committed changes and refetch the relevant state through the authoritative API.

## Selection and acceptance evidence

- Discuss candidates with the operator during each use-case group. Record the specific open view, its reason for needing an asynchronous update, the event, the intended audience, and whether they may see every field. Give status screens a separate Mercure TASK when their list or detail can change while open. The selected flows so far are invitation status (new invitations and committed status changes) and the pending self-registration list (new registrations, address corrections and activation reissues). A selected flow does not approve a specific event payload or expand read authority.
- Create a separate TASK for each approved flow. Follow the [private realtime rules](../epics/00022-EPIC.md#private-realtime-and-react-foundation): exact authorized private topic, full approved canonical payload, publication only after commit, no credentials or private delivery data, and safe renewal and refetch on uncertain continuity. Withhold events that cannot meet those rules.
- Hosts own topic and hub composition; React Foundation owns reusable subscriber behavior. No public or durable event feed, alternative transport or approval of a specific event is included. Use provisional integration priorities starting at 200 so these records do not interrupt the core use-case sequence. Set their final order after the core inventory is numbered.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 200 | [TASK-00279](../tasks/00279-TASK.md) | Refresh invitation status views through private Mercure updates | needs-triage |
| 201 | [TASK-00280](../tasks/00280-TASK.md) | Refresh pending self-registrations through private Mercure updates | needs-triage |
