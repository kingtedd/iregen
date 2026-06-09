<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ApiDefinitionModel;
use App\Models\DataManipulationModel;
use App\Services\SourceResolverService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class DataManipulationController extends ApiBaseController
{
    private DataManipulationModel $manipulations;
    private ApiDefinitionModel $definitions;
    private SourceResolverService $resolver;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->manipulations = new DataManipulationModel();
        $this->definitions = new ApiDefinitionModel();
        $this->resolver = new SourceResolverService();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(200, (int) ($this->request->getGet('per_page') ?? 20)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('data_manipulations dm')
            ->select('dm.*, ad.id as api_definition_ref_id, ad.name as api_definition_name, ad.endpoint as api_definition_endpoint, ad.method as api_definition_method')
            ->join('api_definitions ad', 'ad.id = dm.api_definition_id AND ad.deleted_at IS NULL', 'left')
            ->where('dm.tenant_id', $tenantId)
            ->where('dm.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('dm.name', $search)
                ->orLike('dm.description', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('dm.created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = [];

        foreach ($rows as $row) {
            $normalized = $this->manipulations->normalizeRow($row);
            if ($normalized === null) {
                continue;
            }

            $normalized['api_definition'] = $this->buildApiDefinitionRef($row);
            unset(
                $normalized['api_definition_ref_id'],
                $normalized['api_definition_name'],
                $normalized['api_definition_endpoint'],
                $normalized['api_definition_method']
            );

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
            'description' => 'permit_empty',
            'api_definition_id' => 'permit_empty|max_length[36]',
            'is_active' => 'permit_empty',
            'transformation_rules' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $apiDefinitionId = $this->toNullableString($input['api_definition_id'] ?? null);
        if ($apiDefinitionId !== null && ! $this->definitionExists($apiDefinitionId, $tenantId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'API definition not found in this tenant.',
            ]);
        }

        $rules = $input['transformation_rules'] ?? [];
        if ($rules !== null && ! is_array($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'transformation_rules' => ['transformation_rules must be an array.'],
                ],
            ]);
        }

        $id = Uuid::v4();

        $this->manipulations->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'description' => $this->toNullableString($input['description'] ?? null),
            'api_definition_id' => $apiDefinitionId,
            'transformation_rules' => $this->manipulations->encodeTransformationRules($rules),
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'created_by' => $userId,
        ]);

        return $this->show($id);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('data_manipulations dm')
            ->select('dm.*, ad.id as api_definition_ref_id, ad.name as api_definition_name, ad.endpoint as api_definition_endpoint, ad.method as api_definition_method')
            ->join('api_definitions ad', 'ad.id = dm.api_definition_id AND ad.deleted_at IS NULL', 'left')
            ->where('dm.tenant_id', $tenantId)
            ->where('dm.id', $id)
            ->where('dm.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data manipulation not found.',
            ]);
        }

        $item = $this->manipulations->normalizeRow($row);
        $item['api_definition'] = $this->buildApiDefinitionRef($row);

        unset(
            $item['api_definition_ref_id'],
            $item['api_definition_name'],
            $item['api_definition_endpoint'],
            $item['api_definition_method']
        );

        return $this->response->setJSON($item);
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->manipulations
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data manipulation not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'description' => 'permit_empty',
            'api_definition_id' => 'permit_empty|max_length[36]',
            'is_active' => 'permit_empty',
            'transformation_rules' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $updateData['name'] = (string) $input['name'];
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = $this->toNullableString($input['description']);
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if (array_key_exists('api_definition_id', $input)) {
            $apiDefinitionId = $this->toNullableString($input['api_definition_id']);
            if ($apiDefinitionId !== null && ! $this->definitionExists($apiDefinitionId, $tenantId)) {
                return $this->response->setStatusCode(404)->setJSON([
                    'message' => 'API definition not found in this tenant.',
                ]);
            }

            $updateData['api_definition_id'] = $apiDefinitionId;
        }

        if (array_key_exists('transformation_rules', $input)) {
            if ($input['transformation_rules'] !== null && ! is_array($input['transformation_rules'])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        'transformation_rules' => ['transformation_rules must be an array.'],
                    ],
                ]);
            }

            $updateData['transformation_rules'] = $this->manipulations->encodeTransformationRules($input['transformation_rules']);
        }

        if ($updateData !== []) {
            $this->manipulations->update($id, $updateData);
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

        $existing = $this->manipulations
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data manipulation not found.',
            ]);
        }

        $this->manipulations->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    public function preview(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->manipulations
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data manipulation not found.',
            ]);
        }

        $input = $this->readInput();
        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];

        $result = $this->resolver->resolve('manipulation', $id, $parameters);

        return $this->response->setJSON([
            'ok' => $result['error'] === null,
            'error' => $result['error'],
            'columns' => $result['columns'],
            'rows' => array_slice($result['rows'], 0, 100),
            'total' => count($result['rows']),
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>|null
     */
    private function buildApiDefinitionRef(array $row): ?array
    {
        if (($row['api_definition_ref_id'] ?? null) === null) {
            return null;
        }

        return [
            'id' => (string) $row['api_definition_ref_id'],
            'name' => (string) $row['api_definition_name'],
            'endpoint' => (string) $row['api_definition_endpoint'],
            'method' => (string) $row['api_definition_method'],
        ];
    }

    private function definitionExists(string $id, string $tenantId): bool
    {
        return $this->definitions
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first() !== null;
    }
}
