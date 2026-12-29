# Phase 4 Profiles Module

## Implemented Scope

- Profile domain models:
  - `App\Models\Profile`
  - `App\Models\MentorProfile`
- User relations:
  - `User::profile()`
  - `User::mentorProfile()`
- Validation requests:
  - `UpsertProfileRequest`
  - `UpsertMentorProfileRequest`
- API controller:
  - `ProfileController`

## Endpoints Added

- `GET /api/v1/profiles/me` (authenticated)
- `PUT /api/v1/profiles/me` (authenticated)
- `PUT /api/v1/profiles/me/mentor` (authenticated, mentor role required)
- `GET /api/v1/profiles/{user}` (public profile if `is_public = true`)

## Notes

- Profile `completion_score` is calculated server-side from key profile fields.
- Mentor profile updates are restricted to users with the `mentor` role.
- Public profile endpoint returns `404` when profile is absent or private.

