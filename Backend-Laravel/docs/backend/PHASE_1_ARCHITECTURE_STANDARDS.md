# Phase 1 Architecture Standards

## Folder Structure Baseline

The following directories are now reserved for backend module implementation:

- `app/Http/Controllers/Api/V1/Auth`
- `app/Http/Controllers/Api/V1/Profile`
- `app/Http/Controllers/Api/V1/MentorDiscovery`
- `app/Http/Controllers/Api/V1/Booking`
- `app/Http/Controllers/Api/V1/Messaging`
- `app/Http/Controllers/Api/V1/Admin`
- `app/Http/Controllers/Api/V1/Analytics`
- `app/Http/Controllers/Api/V1/AI`
- `app/Http/Requests/Api`
- `app/Services`
- `app/Repositories`
- `app/Actions`
- `app/Contracts`
- `app/DTOs`
- `app/Enums`
- `app/Support/Api`
- `app/Support/Exceptions`
- `app/Support/Concerns`

## API Contract Rules

- Every API endpoint must return the unified JSON contract:
  - `success` (boolean)
  - `message` (string)
  - `data` or `errors`
  - `meta` (object)
- Controllers should extend `App\Http\Controllers\Api\BaseApiController`.
- Input validation classes should extend `App\Http\Requests\Api\ApiRequest`.

## Route Organization Rules

- API versioning starts at `/api/v1`.
- Domain routes must be separated under `routes/api/v1`.
- `routes/api.php` remains a thin aggregator that only wires route files.

## Error Handling Rules

- API exceptions are normalized in `bootstrap/app.php`.
- 5xx messages are masked in non-debug mode.
- Validation errors return HTTP `422` with structured `errors`.

## Team Workflow Standards

- New feature work must be implemented module-by-module, following roadmap order.
- Every phase must ship with Feature tests and factories before moving forward.
- Keep controllers thin: orchestration only. Business logic belongs in actions/services.

