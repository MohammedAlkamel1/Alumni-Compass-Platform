# Phase 7 Messaging + Notifications

## Implemented Scope

### Messaging (Core)

- Models:
  - `Conversation`
  - `ConversationParticipant`
  - `Message`
- APIs:
  - List conversations (participant-only)
  - Create direct conversation (idempotent)
  - List messages (participant-only)
  - Send message (participant-only)
  - Mark conversation read (updates participant `last_read_at`)

### Notifications (In-App Feed)

- Model:
  - `UserNotification`
- APIs:
  - List notifications for current user
  - Mark single notification as read

## Endpoints Added

All endpoints require `auth.api`.

- `GET /api/v1/messages/conversations`
- `POST /api/v1/messages/conversations`
- `GET /api/v1/messages/conversations/{conversation}/messages`
- `POST /api/v1/messages/conversations/{conversation}/messages`
- `POST /api/v1/messages/conversations/{conversation}/read`
- `GET /api/v1/messages/notifications`
- `POST /api/v1/messages/notifications/{notification}/read`

