# HR Management System - Implementation Plan

## 1. Executive Summary

Production-quality Laravel HR Management System supporting multiple organizational levels, technical and operational tracks, individual user accounts, session attendance, bonuses/minuses, warnings, termination requests, meetings, approval workflows, and complete audit logging.

**Target stack:** Laravel 9.x (PHP 8.0 compatible), MySQL (MariaDB via XAMPP), Blade + Bootstrap 5, lightweight JS / Alpine.js where useful, Laravel Sanctum for the future Flutter API layer, PHPUnit for testing.

## 2. Track List Discrepancy (13 vs 14)

The requirement text says "Create these 13 tracks" but enumerates **14 names** (UI/UX included). Resolution: **preserve all 14 track names** as database records. The enumeration takes precedence over the count; the plan documents 14 tracks. No track is silently discarded. If the project owner wants exactly 13, they must explicitly name the one to remove.

14 tracks: Back-End, C++, Competition, Cybersecurity, Database, Events Management, Flutter, Front-End, HR, Marketing, Media and Photography, Network, Software Testing, UI/UX.

## 3. Requirements Summary

- 35 individual user accounts across 10 roles; no shared/team accounts; users may hold multiple roles when explicitly assigned.
- 10 roles: BOD, Campus Director, Vice Campus Director, Technical High Board, Operational High Board, Technical Board / Instructor, Operational Board / Manager, Operational Board / Vice Manager, HR Manager, HR Member.
- Role and track assignment manageable via UI without code changes.
- Server-side authorization on every protected operation (Policies + query scopes), deny by default, no IDOR, no self-approval of termination by default.
- Sessions, attendance with statuses (Present/Absent/Late/Excused), attendance change history.
- Bonuses/minuses with transaction-based totals (no cached totals), edits/reversals audited.
- Warning requests (HR Member submits -> HR Manager approves/rejects); board members manage warnings directly within track scope.
- Termination request workflow with HR Manager approval, effective-date application, audit trail, self-approval blocked by default.
- Meetings with attendees, optional track association (org-wide meetings supported).
- Append-only audit logging (login, user/role/track changes, sessions, attendance, adjustments, warnings, terminations, meetings, exports, permission changes).
- Role-tailored dashboards: Leadership, HR Manager, HR Member, Board.
- Admin UI: users, roles, track membership/staff assignments, filters, search, confirmation dialogs, export with authorization.
- Seeders/factories for roles, permissions, 14 tracks; idempotent; no insecure production credentials.
- Tests: auth, authorization, track-level visibility, cross-track denial, duplicate attendance, adjustment totals, warning/termination approval/rejection, self-approval prevention, audit, deactivation, dashboard isolation.

## 4. Proposed Architecture

Layered, modular Laravel monolith:

- **Presentation:** Blade layouts + reusable components, Bootstrap 5, Alpine.js for optional interactivity. Route groups by domain (web, api via Sanctum).
- **Application layer:** Controllers (thin), Form Requests (validation), Services (complex business logic: attendance, adjustments, warnings, terminations, meetings, audit).
- **Domain layer:** Eloquent models with scoped queries, accessors, mutators; Laravel Policies for authorization; global query scopes for track visibility.
- **Data layer:** MySQL migrations with FKs, indexes, unique constraints; soft deletes where history must be preserved.
- **Cross-cutting:** Audit service writing append-only audit records within the same DB transaction as the business change; Sanctum for stateless API auth (future Flutter); notifications (mail/log driver) for approvals.

Authorization model separates seven concepts:
1. Membership: user belongs to a track (`track_memberships`).
2. Role: user has a role (`model_has_roles` via Spatie Laravel Permission).
3. Staff responsibility: user is responsible for a track in a staff capacity (`track_staff_assignments`).
4. Permission: ability to perform an action (Spatie permissions).
5. Requester: user who submitted a request.
6. Approver: user who decided a request.
7. Applicator: system/applied effect of an approved action.

## 5. Database Entities and Relationships

Core entities (Phase 1 scope in bold):

- **users** — id, name, email, email_verified_at, password, is_active, remember_token, timestamps, soft deletes (`deleted_at`).
- **roles** (Spatie) — id, name, guard_name, timestamps.
- **permissions** (Spatie) — id, name, guard_name, timestamps.
- **model_has_roles** / **role_has_permissions** / **model_has_permissions** (Spatie).
- **tracks** — id, name, slug (unique), description, category, is_active, timestamps.
- **track_memberships** — id, user_id, track_id, unique(user_id, track_id), timestamps. (Member belongs to track.)
- **track_staff_assignments** — id, user_id, track_id, assignment_type, unique(user_id, track_id, assignment_type), timestamps. (Staff responsibility for a track.)
- sessions — id, track_id, title, description, starts_at, ends_at, location, meeting_link, created_by, attendance_monitor_id, status, timestamps.
- attendances — id, session_id, user_id, status, reason, recorded_by, updated_by, timestamps, unique(session_id, user_id).
- attendance_change_histories — id, attendance_id, changed_by, before (json), after (json), reason, created_at.
- member_adjustments — id, user_id, track_id, type (bonus/minus), points, reason, effective_date, session_id, created_by, reversal_of, timestamps, soft deletes.
- warning_requests — id, target_user_id, track_id, reason, evidence_file_ids, submitted_by, status, reviewer_id, submitted_at, reviewed_at, decision_reason, warning_id, timestamps.
- warnings — id, target_user_id, track_id, reason, evidence_file_ids, issued_by, source_request_id, issued_at, timestamps.
- termination_requests — id, target_user_id, track_id, reason, evidence_file_ids, requested_effective_date, submitted_by, status, reviewer_id, submitted_at, reviewed_at, decision_reason, effective_termination_date, timestamps.
- meetings — id, title, description, track_id (nullable), starts_at, ends_at, location, meeting_link, organizer_id, agenda, status, notes, outcome, follow_up_actions, timestamps.
- meeting_attendees — id, meeting_id, user_id, status, responded_at, timestamps, unique(meeting_id, user_id).
- audit_logs — id, actor_user_id, action, entity_type, entity_id, member_id, track_id, before (json), after (json), reason, approval_request_id, request_correlation_id, ip, user_agent, created_at.
- notifications — id, type, notifiable_type, notifiable_id, data, read_at, timestamps.
- evidence_attachments — id, attachable_type, attachable_id, file_path, original_name, mime_type, size, uploaded_by, timestamps.

Indexes/FKs: all user_id/track_id/session_id columns indexed with FKs; unique constraints prevent duplicate memberships and duplicate attendance; `deleted_at` indexed for soft deletes.

## 6. Role and Permission Matrix

Roles:
- bod, campus_director, vice_campus_director, technical_high_board, operational_high_board, technical_board (instructor), operational_board_manager, operational_board_vice_manager, hr_manager, hr_member.

Access rules (summary):

| Role | Scope | Key abilities |
|---|---|---|
| BOD / Campus Director / Vice Campus Director | All tracks, all users | Full access: users, records, attendance, adjustments, meetings, requests, approvals, reports, audit. |
| HR Manager | All members + all tracks | Manage HR ops, assign HR members to tracks, review/approve/reject warning & termination requests. No automatic leadership privileges. |
| Technical High Board | Technical tracks assigned to them | Attendance, bonus, minus, warning management in scope; termination submission only (no self-approval/execution). |
| Operational High Board | Operational tracks assigned to them | Same as Technical High Board for operational tracks. |
| Technical Board / Instructor | Assigned tracks only | Attendance, bonus, minus, warning management, termination submission within scope. |
| Operational Board / Manager & Vice Manager | Assigned tracks only | Same as above. |
| HR Member | Tracks assigned to them | Attendance, bonus, minus; warning & termination requests (submit only); meeting scheduling in scope. No direct finalization. |

Default: deny by default. Explicit track assignment required for scoped users. Multiple roles: effective permissions are the union of explicitly granted permissions, scoped by each operation's track assignment; a broad permission from one role never bypasses track restrictions for unrelated operations. Self-approval of termination requests prohibited unless an explicit audited policy permits it.

Permissions (non-exhaustive): view_dashboard, manage_users, assign_roles, manage_tracks, assign_track_members, assign_hr_members, assign_board_staff, view_sessions, manage_sessions, record_attendance, manage_adjustments, submit_warning_request, manage_warnings, submit_termination_request, manage_termination_requests, manage_meetings, view_audit_logs, export_reports.

## 7. Implementation Phases

- **Phase 1 - Foundation:** DB config, auth (login/register/logout/password reset), User model, Spatie roles/permissions, Track model + assignments, seeders/factories, initial tests. **DONE** — 18 tests, 100 assertions, all passing.
- **Phase 2 - Authorization:** Policies, track-level query scopes, user/track administration UI, role-based navigation, authorization tests per role. **DONE** — 37 tests total, all passing.
- **Phase 3 - Attendance:** Sessions, attendance records, corrections + history, reports, tests. **DONE** — 19 tests total, all passing.
- **Phase 4 - Adjustments & Disciplinary Workflows:** Bonuses/minuses, warning requests/records, termination requests + approval processing, audit history, workflow tests. **DONE** — 69 tests total, all passing.
- **Phase 5 - Meetings & Notifications:** Meeting scheduling, attendees, reminders, approval notifications. **DONE** — 83 tests total, all passing.
- **Phase 6 - Dashboards & Reports:** Four role-tailored dashboards (leadership, HR manager, HR member, board), search/filtering, exports, reports. **DONE** — 83 tests total, all passing.
- **Phase 7 - Finalization:** Security review, full test suite, migration verification, installation docs, deployment docs, backup/restore instructions.

## 8. Security Considerations

- Server-side authorization on every route/controller action, including direct URL and API calls; policies + scopes prevent IDOR and data leakage via pagination/exports/autocomplete.
- Passwords hashed (bcrypt/argon), never plaintext or logged; no secrets in audit payloads.
- CSRF protection on all state-changing web requests; sanitized Blade output (XSS prevention); `$guarded`/`$fillable` to prevent mass assignment.
- Evidence uploads: validated mime/type/size, stored outside public root, served via signed/authorized routes only.
- Append-only audit logs; no UI edit/delete for audit rows.
- Deny self-approval by default; transactional approval processing to prevent duplicate decisions.
- Rate-sensitive actions left to middleware where appropriate; sessions timed via SESSION_LIFETIME.

## 9. Testing Strategy

PHPUnit feature + unit tests using factories and isolated test data (RefreshDatabase trait). Coverage: authentication, role/permission enforcement, track-level visibility, cross-track denial, direct URL denial, validation, attendance duplicate prevention, bonus/minus calculations, warning approval/rejection, termination approval/rejection, self-approval prevention, audit log creation, historical record preservation, user deactivation, dashboard isolation, unauthorized export denial, concurrent approval attempts. Tests run after each phase; failures fixed before proceeding.

## 10. Bootstrap & Initial Data

Idempotent seeders create the 10 roles, permissions, and 14 tracks without duplicates. No real names/emails/passwords are invented for the 35 initial accounts. A secure bootstrap procedure documents creation of the first administrator; test data is clearly labeled.

## 11. Open Questions for the Project Owner

- Confirm acceptance of all 14 track names (vs the stated count of 13).
- Confirm whether board-issued warnings should also require HR Manager approval (configurable workflow rule supported either way).
- SMTP/mail driver for production notifications (defaults to log driver in dev).
- Evidence attachment storage requirements and retention policy.
- Desired default effective-date behavior for termination requests (immediate vs future-dated).
