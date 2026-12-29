# Phase 2 Database Schema

## Implemented Migration Set

- `profiles` (1:1 with users)
- `mentor_profiles` (mentor-specific settings and approval state)
- `skills` + `mentor_skill` (mentor expertise)
- `mentor_availabilities` (weekly recurring availability windows)
- `bookings` + `booking_events` (scheduling lifecycle + immutable event history)
- `conversations` + `conversation_participants` + `messages` (messaging core)
- `user_notifications` (in-app/user notification feed)
- `admin_audit_logs` (admin observability and compliance trail)
- `analytics_snapshots` (time-series KPI snapshots)
- `ai_requests` (future FastAPI request/response traceability)

## Indexing Strategy Highlights

- Mentor discovery:
  - `profiles(country, city)`
  - `mentor_profiles(accepting_new_mentees, approval_status)`
  - `mentor_skill(skill_id, mentor_user_id)`
- Booking lookups:
  - `bookings(mentor_user_id, starts_at)`
  - `bookings(mentee_user_id, starts_at)`
  - `bookings(status, starts_at)`
- Messaging access patterns:
  - `conversation_participants(user_id, updated_at)`
  - `messages(conversation_id, created_at)`
- Admin/analytics/AI operational queries:
  - `admin_audit_logs(action, created_at)`
  - `analytics_snapshots(metric_key, recorded_at)`
  - `ai_requests(status, created_at)`

## Forward Constraints

- Foreign keys use `cascadeOnDelete` for dependent child records.
- Event-like tables (`booking_events`, `admin_audit_logs`) keep append-only semantics at service layer.
- Status fields are string-based to allow controlled enum expansion in later phases without immediate migration churn.

