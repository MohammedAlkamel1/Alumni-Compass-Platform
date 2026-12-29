# Phase 8 Admin APIs + Analytics

## Admin APIs (role:admin)

All admin endpoints require `auth.api` + `role:admin`.

- `GET /api/v1/admin/users`
  - Lists users with roles + profile/mentor approval summary.
- `GET /api/v1/admin/mentors?status=pending|approved|rejected|all`
  - Lists mentor profiles for approval workflows.
- `PUT /api/v1/admin/mentors/{user}/approval`
  - Body: `{ "approval_status": "approved|rejected|pending" }`
  - Writes audit log entry `mentor.approval.update`.
- `GET /api/v1/admin/audit-logs`
  - Lists audit logs with actor context.

## Analytics APIs (role:admin)

- `GET /api/v1/analytics/kpis`
  - Current KPI counts derived from live tables (users/mentors/bookings/messages).
- `GET /api/v1/analytics/snapshots?metric_key=...`
  - Lists stored `analytics_snapshots`.

## Implemented Components

- Models:
  - `AdminAuditLog`
  - `AnalyticsSnapshot`
- Services:
  - `AdminAuditService`
- Controllers:
  - `UserAdminController`
  - `MentorApprovalController`
  - `AuditLogController`
  - `AnalyticsController`

