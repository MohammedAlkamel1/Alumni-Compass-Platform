# Phase 3 Authentication + OTP + Roles

## Implemented Components

- Auth/roles schema migration:
  - `roles`
  - `role_user`
  - `api_tokens`
  - `otp_codes`
- Models:
  - `App\Models\Role`
  - `App\Models\ApiToken`
  - `App\Models\OtpCode`
- Services:
  - `App\Services\Auth\TokenService`
  - `App\Services\Auth\OtpService`
- Middleware:
  - `auth.api` (`ApiTokenAuthMiddleware`)
  - `role` (`RequireRoleMiddleware`)
- API requests:
  - `RegisterRequest`
  - `LoginRequest`
  - `IssueOtpRequest`
  - `VerifyOtpRequest`
- Controllers:
  - `AuthController`
  - `OtpController`

## Endpoints Added

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `GET /api/v1/auth/me` (requires `auth.api`)
- `POST /api/v1/auth/logout` (requires `auth.api`)
- `POST /api/v1/auth/otp/issue` (requires `auth.api`)
- `POST /api/v1/auth/otp/verify` (requires `auth.api`)

## Notes

- API tokens are hashed at rest (`sha256`) and passed as bearer tokens.
- OTP records are hashed, time-bound (10 minutes), and attempt-limited.
- Role middleware is ready for module-level route protection in upcoming phases.