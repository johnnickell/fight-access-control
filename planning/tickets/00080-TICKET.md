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

- Discuss candidates with the operator during each use-case group. Record the specific open view, its reason for needing an asynchronous update, the event, the intended audience, and whether they may see every field. Give status screens a separate Mercure TASK when their list or detail can change while open. The selected flows so far are invitation status (new invitations and committed status changes) and the pending self-registration list (new registrations, address corrections and activation reissues), the User's current email-change management view, the separate own-session and administrative session lists, the Users directory and administrative User detail, the Roles and Permissions directories, the User Roles and Role Permissions panels, the Agents directory, Agent detail, direct Agent grants panel, one credential-operation status view and credential-operation history, and the Features directory and Feature detail. A selected flow does not approve a specific event payload or expand read authority.
- Create a separate TASK for each approved flow. Follow the [private realtime rules](../epics/00022-EPIC.md#private-realtime-and-react-foundation): exact authorized private topic, full approved canonical payload, publication only after commit, no credentials or private delivery data, and safe renewal and refetch on uncertain continuity. Withhold events that cannot meet those rules.
- Hosts own topic and hub composition; React Foundation owns reusable subscriber behavior. No public or durable event feed, alternative transport or approval of a specific event is included. The 18 Mercure flows use priorities 130–147, after the core sequence. Each flow still needs its own authorized read and audience-safe event selection before enabling publication.

## Child Tasks

| Order | TASK ID | Title | Status |
| --- | --- | --- | --- |
| 130 | [TASK-00279](../tasks/00279-TASK.md) | Refresh invitation status views through private Mercure updates | needs-triage |
| 131 | [TASK-00280](../tasks/00280-TASK.md) | Refresh pending self-registrations through private Mercure updates | needs-triage |
| 132 | [TASK-00293](../tasks/00293-TASK.md) | Refresh the current email-change view through private Mercure updates | needs-triage |
| 133 | [TASK-00298](../tasks/00298-TASK.md) | Refresh one's own sessions view through private Mercure updates | needs-triage |
| 134 | [TASK-00299](../tasks/00299-TASK.md) | Refresh another User's sessions view through private Mercure updates | needs-triage |
| 135 | [TASK-00306](../tasks/00306-TASK.md) | Refresh the Users directory through private Mercure updates | needs-triage |
| 136 | [TASK-00307](../tasks/00307-TASK.md) | Refresh administrative User detail through private Mercure updates | needs-triage |
| 137 | [TASK-00326](../tasks/00326-TASK.md) | Refresh the Roles directory through private Mercure updates | needs-triage |
| 138 | [TASK-00327](../tasks/00327-TASK.md) | Refresh the Permissions directory through private Mercure updates | needs-triage |
| 139 | [TASK-00328](../tasks/00328-TASK.md) | Refresh the User Roles panel through private Mercure updates | needs-triage |
| 140 | [TASK-00329](../tasks/00329-TASK.md) | Refresh the Role Permissions panel through private Mercure updates | needs-triage |
| 141 | [TASK-00350](../tasks/00350-TASK.md) | Refresh the Agents directory through private Mercure updates | needs-triage |
| 142 | [TASK-00351](../tasks/00351-TASK.md) | Refresh Agent detail through private Mercure updates | needs-triage |
| 143 | [TASK-00352](../tasks/00352-TASK.md) | Refresh the direct Agent grants panel through private Mercure updates | needs-triage |
| 144 | [TASK-00353](../tasks/00353-TASK.md) | Refresh one Agent credential-operation status view through private Mercure updates | needs-triage |
| 145 | [TASK-00354](../tasks/00354-TASK.md) | Refresh Agent credential-operation history through private Mercure updates | needs-triage |
| 146 | [TASK-00364](../tasks/00364-TASK.md) | Refresh the Features directory through private Mercure updates | needs-triage |
| 147 | [TASK-00365](../tasks/00365-TASK.md) | Refresh Feature detail through private Mercure updates | needs-triage |
