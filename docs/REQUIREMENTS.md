# HR Management System - Requirements

## Functional Requirements

### Users and access
1. 35 individual user accounts, one account per person, no shared accounts.
2. 10 configurable roles stored in the database; roles assignable via UI without code changes.
3. A user may hold multiple roles when explicitly assigned and authorized.
4. Users can be created, edited, activated, deactivated; deactivated users keep their history.
5. Users filterable/searchable by role, track, active status, name, email.

### Tracks
6. 14 tracks stored as database records (see plan for 13-vs-14 resolution).
7. Track fields: name, description, category, active status.
8. Track membership separate from role assignment and staff responsibility.
9. A member may belong to multiple tracks; membership managed through admin UI.
10. Track membership supports members, HR members, board members/managers.

### Authorization
11. Server-side authorization for every protected operation via Policies/Gates.
12. Deny by default; explicit track assignment required for scoped users.
13. BOD/Campus Director/Vice Campus Director: full access.
14. HR Manager: all members/tracks, HR member track assignment, warning & termination request review.
15. Board roles: attendance/bonus/minus/warning management within assigned tracks; termination submission only, no self-approval/execution by virtue of role.
16. HR Members: submit warning/termination requests; meeting scheduling in scope; no direct finalization.
17. Multiple roles: effective permissions per operation, no unintended bypass of track restrictions.

### Sessions and attendance
18. Sessions: track, title, description, start/end time, location/link, created by, status, optional attendance monitor.
19. Attendance statuses: Present, Absent, Late, Excused.
20. Record/update attendance with required reason on correction; record original and last-changing user.
21. No duplicate attendance per member per session; attendance change history/audit with before/after.
22. Filter by track, session, member, date; summaries and reports.

### Bonuses and minuses
23. Adjustments: member, track, type, amount, reason, effective date, optional session, created by.
24. Totals calculated from transactions, not stored editable totals.
25. Edits/reversals audited; no silent deletion of adjustments affecting reports.

### Warnings
26. HR Members submit warning requests; board members manage warnings directly within scope.
27. HR Managers review/approve/reject HR Member warning requests.
28. Approved request becomes official warning record; no warning before approval.
29. Status lifecycle: Pending, Under Review, Needs Information, Approved, Rejected, Cancelled.
30. Board-issued warnings logged; configurable workflow for future all-warning approval.

### Termination requests
31. Submission by authorized board members and HR Members; review/approve/reject by HR Managers.
32. No self-approval; no immediate deactivation on submission; termination applied at approved effective time.
33. Request fields: target, track, reason, evidence, requested effective date, submitted by/at, status, reviewer, decision at/reason, effective date, resulting status.
34. Transactional processing, reviewer attribution, reassignment/decision history.

### Meetings
35. Meetings: title, description, track (optional), date/time, location/link, organizer, attendees, agenda, status, notes, outcome, follow-up.
36. Add/remove attendees, upcoming view, attendance recording, outcomes, filtering.
37. Org-wide meetings supported for authorized users.

### Audit logging
38. Append-only audit records for login, user/role changes, track changes, sessions, attendance, adjustments, warnings, terminations, meetings, permission changes, exports.
39. Audit fields: actor, action, entity type/id, member, track, before/after, reason, approval request id, timestamp, correlation id; no credentials.
40. No UI edit/delete of audit logs; transactional consistency with business changes.

### Dashboards and reporting
41. Role-tailored dashboards: Leadership, HR Manager, HR Member, Board.
42. All statistics honor the same access restrictions as underlying records.

### UI
43. Responsive sidebar, top nav, profile/logout, role-specific menus, stat cards, searchable/paginated tables, filters/sorting, forms, confirmations, validation errors, status badges, approval pages, member profiles, audit pages, empty states.
44. Bootstrap 5, accessible labels, confirmation steps for sensitive actions.

### Data
45. Normalized schema, FKs, indexes, unique constraints, timestamps, transactions.
46. Soft deletion/deactivation; no hard deletes of users with history.
47. Idempotent seeders for roles, permissions, tracks.

### Testing
48. PHPUnit tests for auth, authorization, track visibility, cross-track denial, validation, attendance duplication, adjustment totals, workflow approval/rejection, self-approval prevention, audit, deactivation, dashboard isolation, export denial.

## Non-Functional Requirements

- Maintainable, secure, extensible; Laravel conventions.
- Future Flutter mobile app support via Sanctum API layer (web first).
- No unnecessary packages or separate frontend frameworks.
