<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\DataSourceModel;
use App\Models\DataSourceVariableModel;
use App\Models\GlobalVariableModel;
use App\Services\ApiHttpService;
use App\Services\DatabaseConnectionService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class DataSourceController extends ApiBaseController
{
    private DataSourceModel $sources;
    private DataSourceVariableModel $variables;
    private GlobalVariableModel $globalVariables;
    private DatabaseConnectionService $dbService;
    private ApiHttpService $httpService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->sources = new DataSourceModel();
        $this->variables = new DataSourceVariableModel();
        $this->globalVariables = new GlobalVariableModel();
        $this->dbService = new DatabaseConnectionService();
        $this->httpService = new ApiHttpService();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 15)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('data_sources ds')
            ->select('ds.*, (SELECT COUNT(*) FROM api_definitions ad WHERE ad.data_source_id = ds.id AND ad.deleted_at IS NULL) as api_definitions_count')
            ->where('ds.tenant_id', $tenantId)
            ->where('ds.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('ds.name', $search)
                ->orLike('ds.type', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('ds.name', 'ASC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = [];
        foreach ($this->sources->normalizeRows($rows, false) as $row) {
            $row['api_definitions_count'] = (int) ($row['api_definitions_count'] ?? 0);
            $items[] = $row;
        }

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    public function store()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'required|max_length[255]',
            'type' => 'required|in_list[database,api]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (! isset($input['config']) || ! is_array($input['config'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'config' => ['The config field is required and must be an object.'],
                ],
            ]);
        }

        if ($this->sources
            ->where('tenant_id', $tenantId)
            ->where('name', (string) $input['name'])
            ->where('deleted_at', null)
            ->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Data source name already exists.',
            ]);
        }

        $type = (string) $input['type'];
        $config = $input['config'];

        if ($type === 'database') {
            $error = $this->validateDatabaseConfig($config);
            if ($error !== null) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => $error,
                ]);
            }
        }

        if ($type === 'api') {
            $baseUrl = trim((string) ($config['base_url'] ?? ''));
            if ($baseUrl === '') {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        'config.base_url' => ['base_url is required for API data sources.'],
                    ],
                ]);
            }
        }

        $sourceId = Uuid::v4();

        $this->sources->insert([
            'id' => $sourceId,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'type' => $type,
            'config' => $this->sources->encodeConfig($config),
            'sql_query' => $input['sql_query'] ?? null,
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'created_by' => $userId,
        ]);

        $created = $this->sources->find($sourceId);

        return $this->response->setStatusCode(201)->setJSON(
            $this->sources->normalizeRow($created, false)
        );
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('data_sources ds')
            ->select('ds.*, (SELECT COUNT(*) FROM api_definitions ad WHERE ad.data_source_id = ds.id AND ad.deleted_at IS NULL) as api_definitions_count')
            ->where('ds.tenant_id', $tenantId)
            ->where('ds.id', $id)
            ->where('ds.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $item = $this->sources->normalizeRow($row, false);
        $item['api_definitions_count'] = (int) ($row['api_definitions_count'] ?? 0);

        return $this->response->setJSON($item);
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $existing = $this->sources->normalizeRow($existing, true);
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'is_active' => 'permit_empty',
            'config' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $name = (string) $input['name'];
            if ($name !== (string) $existing['name']) {
                if ($this->sources
                    ->where('tenant_id', $tenantId)
                    ->where('name', $name)
                    ->where('id !=', $id)
                    ->where('deleted_at', null)
                    ->first() !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Data source name already exists.',
                    ]);
                }
            }

            $updateData['name'] = $name;
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if (array_key_exists('config', $input)) {
            if (! is_array($input['config'])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        'config' => ['The config field must be an object.'],
                    ],
                ]);
            }

            $config = $input['config'];

            if (($existing['type'] ?? '') === 'database') {
                $error = $this->validateDatabaseConfig($config);
                if ($error !== null) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'message' => $error,
                    ]);
                }
            }

            if (($existing['type'] ?? '') === 'api') {
                $baseUrl = trim((string) ($config['base_url'] ?? ''));
                if ($baseUrl === '') {
                    return $this->response->setStatusCode(422)->setJSON([
                        'errors' => [
                            'config.base_url' => ['base_url is required for API data sources.'],
                        ],
                    ]);
                }
            }

            $updateData['config'] = $this->sources->encodeConfig($config);
        }

        if (array_key_exists('sql_query', $input)) {
            $updateData['sql_query'] = $input['sql_query'] ?? null;
        }

        if ($updateData !== []) {
            $this->sources->update($id, $updateData);
        }

        return $this->show($id);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $this->sources->where('id', $id)->where('tenant_id', $tenantId)->delete();

        return $this->response->setJSON([
            'message' => 'Data source deleted.',
        ]);
    }

    public function test(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $source = $this->sources->normalizeRow($source, true);

        if (($source['type'] ?? '') === 'database') {
            $result = $this->dbService->test(is_array($source['config'] ?? null) ? $source['config'] : []);

            $this->sources->update($id, [
                'last_tested_at' => date('Y-m-d H:i:s'),
                'last_test_ok' => ($result['ok'] ?? false) ? 1 : 0,
                'last_test_message' => (string) ($result['message'] ?? ''),
            ]);

            return $this->response->setStatusCode(($result['ok'] ?? false) ? 200 : 422)->setJSON($result);
        }

        $baseUrl = trim((string) (($source['config']['base_url'] ?? null) ?? ''));
        if ($baseUrl === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok' => false,
                'message' => 'API base_url is missing.',
            ]);
        }

        $result = $this->httpService->execute([
            'endpoint' => $baseUrl,
            'method' => 'GET',
            'headers' => [],
            'auth_type' => 'none',
            'auth_config' => [],
        ]);

        $ok = (bool) ($result['ok'] ?? false);

        $this->sources->update($id, [
            'last_tested_at' => date('Y-m-d H:i:s'),
            'last_test_ok' => $ok ? 1 : 0,
            'last_test_message' => (string) ($result['message'] ?? ($ok ? 'Connection successful.' : 'Connection failed.')),
        ]);

        return $this->response->setStatusCode($ok ? 200 : 422)->setJSON([
            'ok' => $ok,
            'message' => (string) ($result['message'] ?? ($ok ? 'Connection successful.' : 'Connection failed.')),
            'status' => $result['status'] ?? null,
            'latency_ms' => $result['latency_ms'] ?? null,
        ]);
    }

    public function query(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $source = $this->sources->normalizeRow($source, true);

        if (($source['type'] ?? '') !== 'database') {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => 'Query is only supported for database sources.',
            ]);
        }

        $input = $this->readInput();
        $sql = trim((string) ($input['sql'] ?? ''));
        $params = is_array($input['params'] ?? null) ? $input['params'] : [];

        if ($sql === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'sql' => ['SQL is required.'],
                ],
            ]);
        }

        // Fetch active global variables for this tenant
        $globalVars = $this->globalVariables
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->findAll();

        $globalVarMap = [];
        foreach ($globalVars as $gv) {
            $globalVarMap[$gv['name']] = $gv['value'];
        }

        // Extract all :param variables from the SQL query
        preg_match_all('/(?<!:):([a-zA-Z_][a-zA-Z0-9_]*)/', $sql, $matches);
        $sqlVariables = array_unique($matches[1] ?? []);

        // Check for unregistered variables (not in global variables)
        $unregisteredVars = array_values(array_diff($sqlVariables, array_keys($globalVarMap)));

        if (! empty($unregisteredVars)) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => 'Unregistered variables found in query.',
                'unregistered_variables' => $unregisteredVars,
                'hint' => 'All variables must be registered in Global Variables before use. Register them at /global-variables or use the Variables picker.',
            ]);
        }

        // Merge global variables with local params (local params take precedence)
        $mergedParams = array_merge($globalVarMap, $params);

        try {
            $result = $this->dbService->query(
                is_array($source['config'] ?? null) ? $source['config'] : [],
                $sql,
                $mergedParams
            );

            return $this->response->setJSON($result);
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Query failed: ' . $exception->getMessage(),
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VARIABLES CRUD
    // ─────────────────────────────────────────────────────────────────────────

    public function variablesIndex(string $dataSourceId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        // Verify data source belongs to tenant
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $dataSourceId)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $variables = $this->variables
            ->where('data_source_id', $dataSourceId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'data' => $this->variables->normalizeRows($variables),
        ]);
    }

    public function variablesStore(string $dataSourceId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        // Verify data source belongs to tenant
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $dataSourceId)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'required|max_length[255]',
            'sql_query' => 'required',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        // Check for duplicate name
        if ($this->variables
            ->where('data_source_id', $dataSourceId)
            ->where('name', (string) $input['name'])
            ->where('deleted_at', null)
            ->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Variable name already exists for this data source.',
            ]);
        }

        $variableId = Uuid::v4();

        $this->variables->insert([
            'id' => $variableId,
            'data_source_id' => $dataSourceId,
            'name' => (string) $input['name'],
            'sql_query' => (string) $input['sql_query'],
            'last_result' => null,
            'last_executed_at' => null,
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
        ]);

        $created = $this->variables->find($variableId);

        return $this->response->setStatusCode(201)->setJSON(
            $this->variables->normalizeRow($created)
        );
    }

    public function variablesUpdate(string $dataSourceId, string $variableId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        // Verify data source belongs to tenant
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $dataSourceId)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $existing = $this->variables
            ->where('data_source_id', $dataSourceId)
            ->where('id', $variableId)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Variable not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'sql_query' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $name = (string) $input['name'];
            if ($name !== (string) $existing['name']) {
                if ($this->variables
                    ->where('data_source_id', $dataSourceId)
                    ->where('name', $name)
                    ->where('id !=', $variableId)
                    ->where('deleted_at', null)
                    ->first() !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Variable name already exists for this data source.',
                    ]);
                }
            }
            $updateData['name'] = $name;
        }

        if (array_key_exists('sql_query', $input)) {
            $updateData['sql_query'] = (string) $input['sql_query'];
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if ($updateData !== []) {
            $this->variables->update($variableId, $updateData);
        }

        $updated = $this->variables->find($variableId);

        return $this->response->setJSON(
            $this->variables->normalizeRow($updated)
        );
    }

    public function variablesDestroy(string $dataSourceId, string $variableId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        // Verify data source belongs to tenant
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $dataSourceId)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $variable = $this->variables
            ->where('data_source_id', $dataSourceId)
            ->where('id', $variableId)
            ->where('deleted_at', null)
            ->first();

        if ($variable === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Variable not found.',
            ]);
        }

        $this->variables->delete($variableId);

        return $this->response->setJSON([
            'message' => 'Variable deleted.',
        ]);
    }

    public function variablesExecute(string $dataSourceId, string $variableId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        // Verify data source belongs to tenant
        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('id', $dataSourceId)
            ->where('deleted_at', null)
            ->first();

        if ($source === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data source not found.',
            ]);
        }

        $variable = $this->variables
            ->where('data_source_id', $dataSourceId)
            ->where('id', $variableId)
            ->where('deleted_at', null)
            ->first();

        if ($variable === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Variable not found.',
            ]);
        }

        $source = $this->sources->normalizeRow($source, true);

        $input = $this->readInput();
        $params = is_array($input['params'] ?? null) ? $input['params'] : [];

        try {
            $result = $this->dbService->query(
                is_array($source['config'] ?? null) ? $source['config'] : [],
                (string) $variable['sql_query'],
                $params
            );

            // Save the result
            $this->variables->update($variableId, [
                'last_result' => $this->variables->encodeLastResult($result),
                'last_executed_at' => date('Y-m-d H:i:s'),
            ]);

            $updated = $this->variables->find($variableId);

            return $this->response->setJSON([
                'variable' => $this->variables->normalizeRow($updated),
                'result' => $result,
            ]);
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Query execution failed: ' . $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function validateDatabaseConfig(array $config): ?string
    {
        $driver = strtolower((string) ($config['driver'] ?? ''));
        if (! in_array($driver, ['mysql', 'pgsql', 'sqlsrv', 'sqlite'], true)) {
            return 'Database driver must be one of mysql, pgsql, sqlsrv, sqlite.';
        }

        $database = trim((string) ($config['database'] ?? ''));
        if ($database === '') {
            return 'Database name/path is required.';
        }

        if ($driver !== 'sqlite') {
            $host = trim((string) ($config['host'] ?? ''));
            if ($host === '') {
                return 'Host is required for non-sqlite drivers.';
            }

            $username = trim((string) ($config['username'] ?? ''));
            if ($username === '') {
                return 'Username is required for non-sqlite drivers.';
            }
        }

        return null;
    }
}
