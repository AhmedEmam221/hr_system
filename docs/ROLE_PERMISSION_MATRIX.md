# HR Management System - Role and Permission Matrix

## Roles (database records)

| Role | Slug | Description |
|---|---|---|
| BOD | bod | Board of Directors |
| Campus Director | campus_director | |
| Vice Campus Director | vice_campus_director | |
| Technical High Board | technical_high_board | |
| Operational High Board | operational_high_board | |
| Technical Board / Instructor | technical_board | |
| Operational Board / Manager | operational_board_manager | |
| Operational Board / Vice Manager | operational_board_vice_manager | |
| HR Manager | hr_manager | |
| HR Member | hr_member | |

## Permissions catalog

| Permission | Slug | Description |
|---|---|---|
| View Dashboard | view_dashboard | See role-tailored dashboard |
| Manage Users | manage_users | Create/edit/activate/deactivate users |
| Assign Roles | assign_roles | Grant/revoke roles on users |
| Manage Tracks | manage_tracks | Create/edit tracks |
| Assign Track Members | assign_track_members | Manage track_memberships |
| Assign HR Members | assign_hr_members | Assign HR Members to tracks |
| Assign Board Staff | assign_board_staff | Assign board/manager staff to tracks |
| View Sessions | view_sessions | List sessions in scope |
| Manage Sessions | manage_sessions | Create/edit sessions |
| Record Attendance | record_attendance | Record/update attendance |
| Manage Adjustments | manage_adjustments | Create/edit/reverse bonuses/minuses |
| Submit Warning Request | submit_warning_request | HR Member: request a warning |
| Manage Warnings | manage_warnings | Board/HR Manager: manage warnings |
| Submit Termination Request | submit_termination_request | Request termination of a member |
| Manage Termination Requests | manage_termination_requests | Approve/reject termination requests |
| Manage Meetings | manage_meetings | Schedule/manage meetings |
| View Audit Logs | view_audit_logs | Read audit history |
| Export Reports | export_reports | Export data (authorized scope only) |

## Role-to-permission grants

| Role | Granted permissions | Track scope |
|---|---|---|
| bod | all permissions | All tracks |
| campus_director | all permissions | All tracks |
| vice_campus_director | all permissions | All tracks |
| technical_high_board | view_sessions, manage_sessions, record_attendance, manage_adjustments, manage_warnings, submit_termination_request, view_dashboard, export_reports | Assigned technical tracks only |
| operational_high_board | view_sessions, manage_sessions, record_attendance, manage_adjustments, manage_warnings, submit_termination_request, view_dashboard, export_reports | Assigned operational tracks only |
| technical_board | view_sessions, manage_sessions, record_attendance, manage_adjustments, manage_warnings, submit_termination_request, view_dashboard | Assigned tracks only |
| operational_board_manager | view_sessions, manage_sessions, record_attendance, manage_adjustments, manage_warnings, submit_termination_request, view_dashboard | Assigned tracks only |
| operational_board_vice_manager | view_sessions, manage_sessions, record_attendance, manage_adjustments, manage_warnings, submit_termination_request, view_dashboard | Assigned tracks only |
| hr_manager | manage_users, assign_track_members, assign_hr_members, manage_adjustments, submit_warning_request, manage_warnings, submit_termination_request, manage_termination_requests, manage_meetings, view_dashboard, view_audit_logs, export_reports | All tracks (HR scope) |
| hr_member | view_sessions, record_attendance, manage_adjustments, submit_warning_request, submit_termination_request, manage_meetings, view_dashboard | Assigned tracks only |

## Key authorization rules

1. Leadership (bod, campus_director, vice_campus_director) has unrestricted access to all tracks/users/records.
2. Role names alone never grant unrestricted access to all tracks; scoped roles require explicit `track_staff_assignments` or `track_memberships`.
3. HR Manager does not inherit leadership permissions unless explicitly assigned.
4. Board roles cannot approve/execute their own termination requests by virtue of board privilege; HR Managers approve/reject; self-approval blocked by default.
5. HR Members cannot finalize warnings or terminations; they submit requests only.
6. Deny by default. Every protected action validated on the backend (URL, POST/PATCH/DELETE, API).
7. Multiple roles: effective permissions = union of explicitly granted permissions, each operation scoped by the relevant track assignment; no broad permission bypasses unrelated track restrictions.

## Initial user distribution (35 accounts, individual accounts only)

| Role | Count |
|---|---:|
| BOD | 1 |
| Campus Director | 1 |
| Vice Campus Director | 2 |
| Technical High Board | 2 |
| Operational High Board | 1 |
| Technical Board / Instructor | 7 |
| Operational Board / Managers and Vice Managers | 9 (includes 2 HR Managers) |
| HR Managers | 2 (included in the 9 above) |
| HR Members | 10 |
| Total | 35 |

The two HR Managers hold their existing individual accounts with the `hr_manager` role; they are part of the original 11 manager/vice-manager group and are not duplicated.
