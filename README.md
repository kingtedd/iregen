# iRegen V3

Current runtime architecture is CI4-native backend + Vue SPA.

## Runtime Status

- Active app/API host: `http://127.0.0.1:8081`
- Active API base: `/api/v1`
- Laravel host (`:8000`) is retired for runtime traffic and returns `410 Gone`.

## Stack

- Backend: CodeIgniter 4 (`ci4-backend/`)
- Frontend: Vue 3 + Pinia + Vue Router + Vite (`resources/js/`)
- Build output: `ci4-backend/public/spa`
- Database: MySQL

## Quick Start

Install dependencies:

```powershell
composer install
npm install
```

Run CI4 API + Vite dev server together:

```powershell
npm run dev:ci4
```

Run CI4 only:

```powershell
npm run serve:ci4
```

Build production SPA assets:

```powershell
npm run build
```

## Cutover Verification

Run one-command CI4 cutover check:

```powershell
npm run cutover:check
```

The command will:

- Build SPA assets
- Run CI4 smoke tests
- Verify CI4 health endpoint

## Key Docs

- CI4 cutover checklist: `docs-backup/CI4_FULL_CUTOVER_CHECKLIST.md`
- CI4 migration details: `ci4-backend/README_MIGRATION_PHASE1.md`
- Historical cleanup notes: `docs-backup/CLEANUP_REPORT.md`
