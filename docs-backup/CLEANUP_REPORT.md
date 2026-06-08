# Cleanup Report

Date: 2026-06-01
Scope: Safe sanitization pass focused on clearly unused code and duplicate artifacts.

## Applied Changes

### 1) Frontend orphan file archived
- Moved from active source:
  - resources/js/views/data-manipulations/DataManipulationsViewWrapper.vue
- Moved to archive folder:
  - resources/js/archive/unused/views/data-manipulations/DataManipulationsViewWrapper.vue
- Reason:
  - File is not referenced by router/imports and duplicates active list/editor behavior from DataManipulationsView.

### 2) Frontend import cleanup
- Updated:
  - resources/js/views/data-manipulations/DataManipulationsView.vue
- Change:
  - Removed unused import FormField.
- Reason:
  - Import was not used in the component template/script.

### 3) Backend dead-code removal in Zabbix service
- Updated:
  - ci4-backend/app/Services/ZabbixFlowService.php
- Removed:
  - runOrchestrationFlow() and related generic helper methods (previous pass)
  - getRun(), getSnapshots(), deleteRun() run-lifecycle helpers (this pass)
- Reason:
  - Generic orchestration and run lifecycle are now centralized in FlowOrchestrationService and consumed via FlowController.
  - ZabbixFlowService now stays focused on runHostItemGraphFlow only.

### 4) Laravel API decommission bridge
- Updated:
  - routes/api.php (historical phase)
- Change:
  - Replaced old Laravel controller-based API map with a temporary proxy route that forwarded `/v1/api` traffic to CI4 upstream.
  - Added temporary proxy environment knob in `.env.example`: `CI4_API_BASE_URL`.
- Reason:
  - Allowed removing Laravel API implementation while keeping Vue API entrypoint stable during migration.

Note (current state):
- This bridge has been retired after full CI4 cutover.
- Laravel API registration is disabled and Laravel runtime host now returns `410 Gone`.

### 5) Archived legacy Laravel API controllers
- Moved from active source:
  - app/Http/Controllers/Api/*
- Moved to archive folder:
  - archive/legacy-laravel/app/Http/Controllers/Api/*
- Reason:
  - Legacy Laravel API controllers are no longer used after CI4 proxy bridge and were cluttering active code paths.

## Validation

- PHP syntax check passed:
  - ci4-backend/app/Services/ZabbixFlowService.php
  - routes/api.php
- Frontend production build passed:
  - npm run build
- Runtime proxy smoke test passed during bridge phase:
  - `GET /v1/api/health` via Laravel proxy returned `200` with CI4 health payload.

## Safety Notes

- Unused frontend file was archived (not hard-deleted) for rollback safety.
- Legacy Laravel API controllers were archived (not hard-deleted) for rollback safety.
- Functional routes and active page imports were preserved.
- No database schema or runtime contract changes were introduced by this cleanup.

## Next Candidate Cleanup (Optional)

- Run an automated import/reference graph audit for PHP classes in ci4-backend/app to detect additional dead classes/methods.
- Expand archive structure by domain if more legacy frontend files are found.
- Add CI check to fail on unused imports for Vue/JS to prevent future drift.
