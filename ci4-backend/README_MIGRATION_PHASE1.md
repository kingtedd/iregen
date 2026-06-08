# iRegen CI4 Migration - Phase 1

This folder contains the migration slice from Laravel to CodeIgniter 4.

## Current Status (Post-Cutover)

- Runtime is CI4-native for both web shell and API.
- Vue SPA is served from CI4.
- Laravel host is retired for runtime traffic (`410 Gone`).
- Legacy Laravel API and Blade-hosting files were moved to `archive/legacy-laravel`.

## Scope in Phase 1

- CI4 scaffold in a dedicated folder: `ci4-backend`
- API base routes under `/api/v1`
- Auth endpoints ported from Laravel contract:
  - `POST /api/v1/auth/login`
  - `GET /api/v1/auth/me`
  - `POST /api/v1/auth/refresh`
  - `POST /api/v1/auth/logout`
- JWT guard/filter for protected routes (`jwtauth`)

## Auth Behavior

- Login resolves tenant by `slug` or `domain`
- Login validates active tenant and active user
- Password validation uses `password_verify`
- Token payload includes `sub`, `tenant_id`, `email`, `iat`, `exp`

## Important Notes

- This implementation keeps API response shape close to current Laravel responses.
- Logout is stateless (client removes token). Token invalidation blacklist is not yet implemented.
- For production, replace `authToken.secret` in `.env`.

## Local Run (when PHP has required extensions)

```powershell
Push-Location ci4-backend
& "C:\xampp\php\php.exe" spark serve --host 127.0.0.1 --port 8100
Pop-Location
```

## CI4-native Vue SPA Run

The Vue SPA is now served by CI4 directly (not by Laravel Blade).

From the repository root:

```powershell
npm run dev:ci4
```

This runs both services together:

- CI4 backend at `http://127.0.0.1:8081`
- Vite dev server at `http://127.0.0.1:5173`

For production-like local testing:

```powershell
npm run build
php ci4-backend/spark serve --host 127.0.0.1 --port 8081
```

Notes:

- CI4 serves the SPA shell on non-API routes (`/`, `/login`, and other app paths).
- API calls continue to target `/api/v1` on the CI4 host.
- `spa.devServerUrl` in `ci4-backend/.env` controls dev-server injection.

## Automated API Smoke Test

Use this when you want repeatable end-to-end API verification with automatic server handling.

```powershell
Push-Location ci4-backend
powershell -ExecutionPolicy Bypass -File .\scripts\run-smoke-with-server.ps1
Pop-Location
```

Behavior:

- If no CI4 server is running on 127.0.0.1:8081, the wrapper starts one.
- The wrapper executes `scripts/smoke-test-api.ps1` against `/api/v1`.
- Temporary test records are created and then removed by the smoke script.
- The wrapper stops the server only if it started it.

Optional parameters:

- `-PhpExe "C:\xampp\php\php.exe"`
- `-BindAddress "127.0.0.1"`
- `-Port 8081`
- `-Email "admin@iregen.local"`
- `-Password (ConvertTo-SecureString "password" -AsPlainText -Force)`
- `-Tenant "default"`
- `-KeepServerRunning`

## Health Check

- `GET /api/v1/health`

## Next Slice

- Port middleware for tenant access parity
- Port role/permission/authz guards
- Port `users`, `roles`, and `permissions` modules
