# Phase 5 Mentor Discovery APIs

## Implemented Scope

- New models:
  - `Skill`
  - `MentorAvailability`
- User relations added:
  - `skills()`
  - `mentorAvailabilities()`
- Discovery request validation:
  - `MentorIndexRequest`
- Discovery controller:
  - `MentorDiscoveryController`

## Endpoints Added

- `GET /api/v1/mentors`
- `GET /api/v1/mentors/{user}`

## Query Capabilities

- Keyword search (`q`) across mentor name, profile headline, and bio.
- Location filtering (`country`, `city`).
- Skills filtering by skill `slug` array.
- Mentor profile filtering:
  - `min_years_experience`
  - `max_hourly_rate_cents`
  - `accepting_new_mentees`
- Weekly availability filter (`day_of_week`).
- Sorting options:
  - `relevance` (default)
  - `experience`
  - `price_low`
  - `price_high`
  - `recent`
- Pagination (`per_page` up to 50).

## Visibility Rules

- List and detail APIs only expose mentors who:
  - Have `mentor` role.
  - Have public profile.
  - Have mentor profile approved (`approval_status = approved`).

