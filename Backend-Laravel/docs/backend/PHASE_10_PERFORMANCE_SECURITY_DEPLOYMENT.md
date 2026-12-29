# Phase 10 Performance + Security + Deployment

## Implemented Now

### Rate Limiting

Defined rate limiters in `bootstrap/app.php`:

- `auth`: 10/min per IP+email (register/login)
- `otp`: 5/min per IP+user (OTP issue/verify)
- `api`: 120/min per IP+user (global API)

Applied:

- `throttle:auth` to auth register/login routes
- `throttle:otp` to OTP issue/verify routes
- `throttle:api` wrapper around `/api/v1/*`

### Security Headers

Added `App\Http\Middleware\SecurityHeadersMiddleware` and appended globally:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`
- `Strict-Transport-Security` when HTTPS

### CORS

Added `config/cors.php` with env-driven allowed origins:

- `.env`: `CORS_ALLOWED_ORIGINS=http://localhost,http://127.0.0.1`

## Next Operational Steps (for deployment phase completion later)

- Set `APP_ENV=production`, `APP_DEBUG=false`
- Use HTTPS and configure trusted proxy headers if behind a load balancer
- Enable production cache:
  - `php artisan config:cache`
  - `php artisan route:cache`
  - `php artisan view:cache`
- Configure queue worker (supervisor/systemd) for `QUEUE_CONNECTION=database` or switch to Redis in production
- Centralized logs (stdout + aggregation) and error tracking

