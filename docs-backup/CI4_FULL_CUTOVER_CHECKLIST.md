# CI4 Full Cutover Checklist (June 1, 2026)

## Scope

This checklist records the transition from hybrid Laravel+CI4 to CI4-native backend + Vue SPA.

## 1) Endpoint parity audit

Status: PASS

Evidence:
- Frontend API usage is normalized to `VITE_API_URL` with default `/api/v1`.
- CI4 route map contains all module endpoints consumed by current Vue pages:
  - auth (`/auth/login`, `/auth/me`, `/auth/logout`, `/auth/refresh`, `/me/profile`)
  - users, roles, permissions
  - menus, modules, tenants
  - data-sources, api-definitions, data-manipulations, data-analyses, table-views
  - report-templates, report-jobs (+ download)
  - notifications (+ unread-count, mark-as-read, mark-all-as-read)
  - flows (orchestrations, templates CRUD, runs/temp/cleanup)
- CI4 smoke test completed with `E2E_SMOKE_OK` and cleanup done.

## 2) Final cutover checklist

Status: PASS

Completed:
- Vue build output served by CI4 from `ci4-backend/public/spa`.
- CI4 SPA shell routing enabled (`/`, `/login`, and app path fallbacks).
- Laravel web host retired from runtime traffic (returns `410 Gone` for all paths).
- Laravel API registration removed from bootstrap.
- Legacy Laravel API proxy/base env vars removed.

Operational defaults:
- CI4 app host: `http://127.0.0.1:8081`
- CI4 API base: `/api/v1`
- Vue dev server: `http://127.0.0.1:5173`

## 3) Hard cut execution

Status: PASS

Hard cut actions applied:
- Disabled Laravel API route registration in `bootstrap/app.php` (removed `api` and `apiPrefix` wiring).
- Removed `CI4_API_BASE_URL` and `CI4_APP_BASE_URL` from `.env` and `.env.example`.
- Retired Laravel host web traffic with explicit `410 Gone` response in `routes/web.php`.

Operational verification command:

```powershell
npm run cutover:check
```

This command builds SPA assets, ensures CI4 API smoke test passes, and confirms CI4 health endpoint.

## 4) Archived Laravel files

Moved to archive:
- `routes/api.php` -> `archive/legacy-laravel/routes/api.php`
- `routes/web.php` transitional redirect copy -> `archive/legacy-laravel/routes/web.redirect.php`
- `resources/views/welcome.blade.php` -> `archive/legacy-laravel/resources/views/welcome.blade.php`

Reason:
- Both files were part of Laravel-hosted SPA/API-proxy mode and are no longer active after CI4-native cutover.
