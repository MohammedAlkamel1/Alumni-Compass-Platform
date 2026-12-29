# Phase 9 FastAPI AI Integration

## Implemented Components

- Service config (`config/services.php`):
  - `services.fastapi.base_url`
  - `services.fastapi.api_key`
  - `services.fastapi.timeout_seconds`
  - `services.fastapi.retries`
- Local env keys added in `.env`:
  - `FASTAPI_BASE_URL`
  - `FASTAPI_API_KEY`
  - `FASTAPI_TIMEOUT_SECONDS`
  - `FASTAPI_RETRIES`
- Models:
  - `AiRequest` (writes to `ai_requests`)
- Services:
  - `FastApiClient` (timeout + retry + JSON + optional bearer)
  - `AiGatewayService` (logs every call in DB with latency + status)
- API:
  - `POST /api/v1/ai/infer` (requires `auth.api`)

## API Contract

Request:

- `operation`: `recommendations | summary | match`
- `payload`: free-form object passed to FastAPI

FastAPI destination:

- `POST {FASTAPI_BASE_URL}/v1/{operation}`

## Observability

Every request is logged to `ai_requests` with:

- `status`: `queued|succeeded|failed`
- `latency_ms`
- `request_payload`, `response_payload`
- `error_message`
- `processed_at`

