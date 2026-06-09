<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ApiDefinitionModel;
use App\Models\DataSourceModel;
use App\Services\ApiRequestService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class ApiDefinitionController extends ApiBaseController
{
    private ApiDefinitionModel $definitions;
    private DataSourceModel $sources;
    private ApiRequestService $requestService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->definitions = new ApiDefinitionModel();
        $this->sources = new DataSourceModel();
        $this->requestService = new ApiRequestService();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(200, (int) ($this->request->getGet('per_page') ?? 15)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('api_definitions d')
            ->select('d.*, ds.id as data_source_ref_id, ds.name as data_source_name, ds.type as data_source_type')
            ->join('data_sources ds', 'ds.id = d.data_source_id AND ds.deleted_at IS NULL', 'left')
            ->where('d.tenant_id', $tenantId)
            ->where('d.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('d.name', $search)
                ->orLike('d.endpoint', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('d.name', 'ASC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = [];

        foreach ($rows as $row) {
            $normalized = $this->definitions->normalizeRow($row, false);
            if ($normalized === null) {
                continue;
            }

            $normalized['data_source'] = $this->buildDataSourceRef($row);
            unset($normalized['data_source_ref_id'], $normalized['data_source_name'], $normalized['data_source_type']);

            $items[] = $normalized;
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
            'endpoint' => 'required|max_length[2048]',
            'method' => 'required|in_list[GET,POST,PUT,PATCH,DELETE]',
            'data_source_id' => 'permit_empty|max_length[36]',
            'auth_type' => 'permit_empty|in_list[none,bearer,api_key,basic]',
            'description' => 'permit_empty|max_length[1000]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $dataSourceId = $this->toNullableString($input['data_source_id'] ?? null);
        if ($dataSourceId !== null) {
            if ($this->sources
                ->where('id', $dataSourceId)
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->first() === null) {
                return $this->response->setStatusCode(404)->setJSON([
                    'message' => 'Data source not found in this tenant.',
                ]);
            }
        }

        foreach (['parameters', 'headers', 'request_template', 'variables', 'auth_config'] as $jsonField) {
            if (array_key_exists($jsonField, $input) && $input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        $jsonField => [$jsonField . ' must be an object or array.'],
                    ],
                ]);
            }
        }

        $definitionId = Uuid::v4();

        $this->definitions->insert([
            'id' => $definitionId,
            'tenant_id' => $tenantId,
            'data_source_id' => $dataSourceId,
            'name' => (string) $input['name'],
            'endpoint' => (string) $input['endpoint'],
            'method' => strtoupper((string) $input['method']),
            'parameters' => $this->encodeJson($input['parameters'] ?? null),
            'headers' => $this->encodeJson($input['headers'] ?? null),
            'auth_type' => (string) ($input['auth_type'] ?? 'none'),
            'auth_config' => $this->definitions->encodeAuthConfig($input['auth_config'] ?? null),
            'request_template' => $this->encodeJson($input['request_template'] ?? null),
            'variables' => $this->encodeJson($input['variables'] ?? null),
            'description' => $this->toNullableString($input['description'] ?? null),
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'created_by' => $userId,
        ]);

        return $this->show($definitionId);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('api_definitions d')
            ->select('d.*, ds.id as data_source_ref_id, ds.name as data_source_name, ds.type as data_source_type')
            ->join('data_sources ds', 'ds.id = d.data_source_id AND ds.deleted_at IS NULL', 'left')
            ->where('d.tenant_id', $tenantId)
            ->where('d.id', $id)
            ->where('d.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found.',
            ]);
        }

        $item = $this->definitions->normalizeRow($row, false);
        $item['data_source'] = $this->buildDataSourceRef($row);

        unset($item['data_source_ref_id'], $item['data_source_name'], $item['data_source_type']);

        return $this->response->setJSON($item);
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'endpoint' => 'permit_empty|max_length[2048]',
            'method' => 'permit_empty|in_list[GET,POST,PUT,PATCH,DELETE]',
            'data_source_id' => 'permit_empty|max_length[36]',
            'auth_type' => 'permit_empty|in_list[none,bearer,api_key,basic]',
            'description' => 'permit_empty|max_length[1000]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        foreach (['name', 'endpoint'] as $field) {
            if (array_key_exists($field, $input) && trim((string) $input[$field]) !== '') {
                $updateData[$field] = (string) $input[$field];
            }
        }

        if (array_key_exists('method', $input) && trim((string) $input['method']) !== '') {
            $updateData['method'] = strtoupper((string) $input['method']);
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = $this->toNullableString($input['description']);
        }

        if (array_key_exists('auth_type', $input)) {
            $updateData['auth_type'] = (string) $input['auth_type'];
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if (array_key_exists('data_source_id', $input)) {
            $dataSourceId = $this->toNullableString($input['data_source_id']);

            if ($dataSourceId !== null) {
                if ($this->sources
                    ->where('id', $dataSourceId)
                    ->where('tenant_id', $tenantId)
                    ->where('deleted_at', null)
                    ->first() === null) {
                    return $this->response->setStatusCode(404)->setJSON([
                        'message' => 'Data source not found in this tenant.',
                    ]);
                }
            }

            $updateData['data_source_id'] = $dataSourceId;
        }

        foreach (['parameters', 'headers', 'request_template', 'variables'] as $jsonField) {
            if (array_key_exists($jsonField, $input)) {
                if ($input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'errors' => [
                            $jsonField => [$jsonField . ' must be an object or array.'],
                        ],
                    ]);
                }

                $updateData[$jsonField] = $this->encodeJson($input[$jsonField]);
            }
        }

        if (array_key_exists('auth_config', $input)) {
            if ($input['auth_config'] !== null && ! is_array($input['auth_config'])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        'auth_config' => ['auth_config must be an object.'],
                    ],
                ]);
            }

            $updateData['auth_config'] = $this->definitions->encodeAuthConfig($input['auth_config']);
        }

        if ($updateData !== []) {
            $this->definitions->update($id, $updateData);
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

        $definition = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($definition === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found.',
            ]);
        }

        $this->definitions->delete($id);

        return $this->response->setJSON([
            'message' => 'API definition deleted.',
        ]);
    }

    public function detectVariables(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $definition = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($definition === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found.',
            ]);
        }

        $definition = $this->definitions->normalizeRow($definition, false);
        $variables = $this->definitions->detectVariables($definition);

        return $this->response->setJSON([
            'detected_variables' => $variables,
            'count' => count($variables),
        ]);
    }

    public function testRequest(string $id)
    {
        return $this->runRequest($id, 'parameter_values');
    }

    public function test(string $id)
    {
        return $this->runRequest($id, 'parameters');
    }

    public function execute(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $definition = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->first();

        if ($definition === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found or inactive.',
            ]);
        }

        $definition = $this->definitions->normalizeRow($definition, true);
        $input = $this->readInput();
        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];

        $result = $this->requestService->executeRequest($definition, $parameters);

        if (! (bool) ($result['ok'] ?? false)) {
            return $this->response->setStatusCode(502)->setJSON([
                'message' => (string) ($result['error'] ?? 'API call failed.'),
                'status' => $result['status'] ?? null,
            ]);
        }

        return $this->response->setJSON([
            'data' => $result['body'] ?? null,
            'latency_ms' => $result['latency_ms'] ?? null,
        ]);
    }

    private function runRequest(string $id, string $paramField)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $definition = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($definition === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found.',
            ]);
        }

        $definition = $this->definitions->normalizeRow($definition, true);
        $input = $this->readInput();
        $parameters = is_array($input[$paramField] ?? null) ? $input[$paramField] : [];

        $result = $this->requestService->executeRequest($definition, $parameters);

        return $this->response->setStatusCode((bool) ($result['ok'] ?? false) ? 200 : 422)->setJSON($result);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>|null
     */
    private function buildDataSourceRef(array $row): ?array
    {
        if (($row['data_source_ref_id'] ?? null) === null) {
            return null;
        }

        return [
            'id' => (string) $row['data_source_ref_id'],
            'name' => (string) $row['data_source_name'],
            'type' => (string) $row['data_source_type'],
        ];
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            json_decode($trimmed, true);
            return json_last_error() === JSON_ERROR_NONE ? $trimmed : null;
        }

        return null;
    }
}
