# HR Management System - Database Design

## Conventions

- InnoDB, utf8mb4, `id` big integer PK, `timestamps()` on all tables.
- FKs on all `user_id`, `track_id`, `session_id`, `meeting_id` columns; `ON DELETE CASCADE` only where history is not required, otherwise `RESTRICT`/`SET NULL`.
- Unique constraints: `track_memberships(user_id, track_id)`, `track_staff_assignments(user_id, track_id, assignment_type)`, `attendances(session_id, user_id)`, `meeting_attendees(meeting_id, user_id)`, `tracks.slug`, `users.email`.
- Soft deletes (`deleted_at`, nullable, indexed) on `users` and `member_adjustments`; audit tables are append-only (no deletes).
- Indexes for query performance: `track_memberships(track_id)`, `track_staff_assignments(track_id)`, `attendances(session_id)`, `attendances(user_id)`, `member_adjustments(user_id, track_id)`, `warning_requests(status, target_user_id)`, `termination_requests(status, target_user_id)`, `audit_logs(actor_user_id, created_at)`, `audit_logs(entity_type, entity_id)`, `audit_logs(request_correlation_id)`.
- JSON columns for `before`/`after` audit payloads; sensitive values (passwords, tokens) stripped before storage.

## Tables

### users
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| name | string | |
| email | string | unique, indexed |
| email_verified_at | timestamp | nullable |
| password | string | hashed only |
| is_active | boolean | default true; deactivation mechanism |
| remember_token | string | nullable |
| timestamps | | |
| deleted_at | timestamp | nullable soft delete |

### roles / permissions / model_has_roles / role_has_permissions / model_has_permissions

Provided by `spatie/laravel-permission` migrations. Guard `web`.

### tracks
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| name | string | |
| slug | string | unique, indexed |
| description | text | nullable |
| category | string | technical/operational/hr/management |
| is_active | boolean | default true |
| timestamps | | |

### track_memberships
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| user_id | bigInteger | FK users(id), indexed |
| track_id | bigInteger | FK tracks(id), indexed |
| unique(user_id, track_id) | | prevents duplicate membership |
| timestamps | | |

Meaning: a staff member belongs to this track.

### track_staff_assignments
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| user_id | bigInteger | FK users(id), indexed |
| track_id | bigInteger | FK tracks(id), indexed |
| assignment_type | string | technical_high_board, operational_high_board, technical_board, operational_board_manager, operational_board_vice_manager, hr_member |
| unique(user_id, track_id, assignment_type) | | |
| timestamps | | |

Meaning: user has staff responsibility for a track in this capacity. Separate from membership and from global role.

### sessions
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| track_id | bigInteger | FK tracks(id) |
| title | string | |
| description | text | nullable |
| starts_at | timestamp | |
| ends_at | timestamp | |
| location | string | nullable |
| meeting_link | string | nullable |
| created_by | bigInteger | FK users(id) |
| attendance_monitor_id | bigInteger | FK users(id), nullable |
| status | string | scheduled/in_progress/completed/cancelled |
| timestamps | | |

### attendances
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| session_id | bigInteger | FK sessions(id), cascade |
| user_id | bigInteger | FK users(id) |
| status | string | present/absent/late/excused |
| reason | text | nullable |
| recorded_by | bigInteger | FK users(id) |
| updated_by | bigInteger | FK users(id), nullable |
| unique(session_id, user_id) | | prevents duplicate attendance |
| timestamps | | |

### attendance_change_histories
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| attendance_id | bigInteger | FK attendances(id), cascade |
| changed_by | bigInteger | FK users(id) |
| before | json | nullable |
| after | json | nullable |
| reason | text | nullable |
| created_at | timestamp | |

### member_adjustments
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| user_id | bigInteger | FK users(id) (the member receiving adjustment) |
| track_id | bigInteger | FK tracks(id) |
| type | string | bonus/minus |
| points | decimal(12,2) | |
| reason | text | |
| effective_date | date | |
| session_id | bigInteger | FK sessions(id), nullable |
| created_by | bigInteger | FK users(id) |
| reversal_of | bigInteger | FK member_adjustments(id), nullable |
| timestamps | | |
| deleted_at | timestamp | nullable soft delete |

### warning_requests
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| target_user_id | bigInteger | FK users(id) |
| track_id | bigInteger | FK tracks(id) |
| reason | text | |
| submitted_by | bigInteger | FK users(id) |
| status | string | pending/under_review/needs_information/approved/rejected/cancelled |
| reviewer_id | bigInteger | FK users(id), nullable |
| submitted_at | timestamp | |
| reviewed_at | timestamp | nullable |
| decision_reason | text | nullable |
| warning_id | bigInteger | FK warnings(id), nullable (resulting official warning) |
| timestamps | | |

### warnings
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| target_user_id | bigInteger | FK users(id) |
| track_id | bigInteger | FK tracks(id) |
| reason | text | |
| issued_by | bigInteger | FK users(id) |
| source_request_id | bigInteger | FK warning_requests(id), nullable |
| issued_at | timestamp | |
| timestamps | | |

### termination_requests
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| target_user_id | bigInteger | FK users(id) |
| track_id | bigInteger | FK tracks(id), nullable |
| reason | text | |
| requested_effective_date | date | nullable |
| submitted_by | bigInteger | FK users(id) |
| status | string | pending/under_review/needs_information/approved/rejected/cancelled |
| reviewer_id | bigInteger | FK users(id), nullable |
| submitted_at | timestamp | |
| reviewed_at | timestamp | nullable |
| decision_reason | text | nullable |
| effective_termination_date | date | nullable |
| timestamps | | |

### meetings
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| title | string | |
| description | text | nullable |
| track_id | bigInteger | FK tracks(id), nullable (org-wide meeting) |
| starts_at | timestamp | |
| ends_at | timestamp | nullable |
| location | string | nullable |
| meeting_link | string | nullable |
| organizer_id | bigInteger | FK users(id) |
| agenda | text | nullable |
| status | string | scheduled/ongoing/completed/cancelled |
| notes | text | nullable |
| outcome | text | nullable |
| follow_up_actions | text | nullable |
| timestamps | | |

### meeting_attendees
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| meeting_id | bigInteger | FK meetings(id), cascade |
| user_id | bigInteger | FK users(id) |
| status | string | invited/attended/absent/excused |
| responded_at | timestamp | nullable |
| unique(meeting_id, user_id) | | |
| timestamps | | |

### audit_logs
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| actor_user_id | bigInteger | FK users(id), nullable |
| action | string | indexed |
| entity_type | string | indexed |
| entity_id | bigInteger | indexed |
| member_id | bigInteger | FK users(id), nullable |
| track_id | bigInteger | FK tracks(id), nullable |
| before | json | nullable |
| after | json | nullable |
| reason | text | nullable |
| approval_request_id | bigInteger | nullable |
| request_correlation_id | string | indexed |
| ip | string | nullable |
| user_agent | text | nullable |
| created_at | timestamp | indexed |

### notifications
Standard Laravel notifications table (notifiable morphs, type, data, read_at, timestamps).

### evidence_attachments
| Column | Type | Notes |
|---|---|---|
| id | bigIncrements | PK |
| attachable_type | string | indexed |
| attachable_id | bigInteger | indexed |
| file_path | string | stored outside public root |
| original_name | string | |
| mime_type | string | |
| size | bigInteger | |
| uploaded_by | bigInteger | FK users(id) |
| timestamps | | |

## Seed data

- tracks: the 14 names, each with category and is_active=true; seeder uses `firstOrCreate` by slug for idempotency.
- roles: the 10 role names; permissions catalog; role-permission grants per matrix.

## Integrity rules enforced by migrations

- No duplicate track membership per user/track.
- No duplicate staff assignment per user/track/type.
- No duplicate attendance per session/member.
- Adjustment reversal chains via `reversal_of` FK (self-referential).
- Deleting a track restricts while memberships/assignments exist (FK restrict).
