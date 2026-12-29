# Phase 6 Booking + Scheduling Engine

## Implemented Scope

- Booking models:
  - `Booking`
  - `BookingEvent`
- User relations:
  - `mentorBookings()`
  - `menteeBookings()`
- Booking requests:
  - `StoreBookingRequest`
  - `RescheduleBookingRequest`
- Booking controller:
  - `BookingController`

## Endpoints Added

- `GET /api/v1/bookings/mentors/{user}/slots`
- `GET /api/v1/bookings` (auth)
- `POST /api/v1/bookings` (auth)
- `POST /api/v1/bookings/{booking}/confirm` (auth)
- `POST /api/v1/bookings/{booking}/cancel` (auth)
- `POST /api/v1/bookings/{booking}/reschedule` (auth)

## Core Behaviors

- Prevents overlapping `pending` / `confirmed` bookings for both mentor and mentee.
- Creates immutable booking event log entries on lifecycle transitions.
- Enforces role-safe actions:
  - Confirm: mentor-only.
  - Cancel/Reschedule: booking participants only.
- Reschedule creates a new booking linked by `reschedule_of_id` and closes old booking.