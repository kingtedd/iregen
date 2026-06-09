<?php

namespace App\Controllers\Api;

use App\Models\OpensheetSyncRunModel;
use App\Models\OpensheetSheetRegistryModel;
use App\Models\OpensheetSheetColumnModel;
use App\Models\OpensheetSheetSyncModel;
use App\Services\OpensheetSyncService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class OpensheetController extends ApiBaseController
{
    private OpensheetSheetRegistryModel $registry;
    private OpensheetSyncRunModel $syncRuns;
    private OpensheetSheetSyncModel $sheetSyncs;
    private OpensheetSyncService $syncService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->registry    = new OpensheetSheetRegistryModel();
        $this->syncRuns    = new OpensheetSyncRunModel();
        $this->sheetSyncs  = new OpensheetSheetSyncModel();
        $this->syncService = new OpensheetSyncService();
    }

    /**
     * GET /opensheet/registry
     * List all registered sheets.
     */
    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $rows = db_connect()->table('opensheet_sheet_registry')
            ->orderBy('sheet_name', 'ASC')
            ->get()
            ->getResultArray();

        $items = $this->registry->normalizeRows($rows);

        return $this->response->setJSON([
            'data' => $items,
        ]);
    }

    /**
     * GET /opensheet/registry/(:segment)
     * Show single sheet registry entry with columns.
     */
    public function show(string $sheetName)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $row = db_connect()->table('opensheet_sheet_registry')
            ->where('sheet_name', $sheetName)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Sheet not found in registry.',
            ]);
        }

        $item = $this->registry->normalizeRow($row);

        // Get columns
        $columns = db_connect()->table('opensheet_sheet_columns')
            ->where('sheet_name', $sheetName)
            ->orderBy('ordinal_position', 'ASC')
            ->get()
            ->getResultArray();

        $item['columns'] = (new OpensheetSheetColumnModel())->normalizeRows($columns);

        return $this->response->setJSON(['data' => $item]);
    }

    /**
     * GET /opensheet/sync-runs
     * List sync run history.
     */
    public function syncRuns()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 15)));
        $offset  = ($page - 1) * $perPage;

        $builder = db_connect()->table('opensheet_sync_runs');

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('started_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->syncRuns->normalizeRows($rows);

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    /**
     * GET /opensheet/sync-runs/(:num)
     * Show single sync run with sheet sync details.
     */
    public function showSyncRun(int $runId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $row = db_connect()->table('opensheet_sync_runs')
            ->where('id', $runId)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Sync run not found.',
            ]);
        }

        $item = $this->syncRuns->normalizeRow($row);

        $sheetSyncs = db_connect()->table('opensheet_sheet_syncs')
            ->where('sync_run_id', $runId)
            ->orderBy('sheet_name', 'ASC')
            ->get()
            ->getResultArray();

        $item['sheet_syncs'] = $this->sheetSyncs->normalizeRows($sheetSyncs);

        return $this->response->setJSON(['data' => $item]);
    }

    /**
     * POST /opensheet/sync
     * Trigger a sync for specified sheets.
     * Body: { base_url: string, sheets: string[] }
     */
    public function sync()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'base_url' => 'required|valid_url',
            'sheets'   => 'required',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $baseUrl = trim((string) $input['base_url']);
        $sheets  = is_array($input['sheets']) ? $input['sheets'] : [];

        if ($sheets === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['sheets' => ['At least one sheet name is required.']],
            ]);
        }

        $result = $this->syncService->runSync($baseUrl, $sheets);

        return $this->response->setJSON([
            'message' => "Sync completed: {$result['success']} success, {$result['failure']} failure.",
            'data'    => $result,
        ]);
    }

    /**
     * POST /opensheet/registry/(:segment)/test
     * Test fetch a single sheet.
     */
    public function test(string $sheetName)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();
        $baseUrl = trim((string) ($input['base_url'] ?? ''));

        if ($baseUrl === '') {
            // Try to get from registry
            $row = db_connect()->table('opensheet_sheet_registry')
                ->where('sheet_name', $sheetName)
                ->get()
                ->getRowArray();

            if ($row !== null && ! empty($row['source_url'])) {
                $baseUrl = preg_replace('/\/' . preg_quote($sheetName, '/') . '$/', '', $row['source_url']);
            }
        }

        if ($baseUrl === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['base_url' => ['base_url is required when sheet is not in registry.']],
            ]);
        }

        $result = $this->syncService->fetchSheet($baseUrl, $sheetName);

        return $this->response->setJSON([
            'data' => $result,
        ]);
    }
}
