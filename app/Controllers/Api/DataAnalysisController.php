<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ApiDefinitionModel;
use App\Models\DataAnalysisModel;
use App\Models\DataManipulationModel;
use App\Models\DataSourceModel;
use App\Services\SourceResolverService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class DataAnalysisController extends ApiBaseController
{
    private DataAnalysisModel $analyses;
    private DataSourceModel $sources;
    private ApiDefinitionModel $definitions;
    private DataManipulationModel $manipulations;
    private SourceResolverService $resolver;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->analyses = new DataAnalysisModel();
        $this->sources = new DataSourceModel();
        $this->definitions = new ApiDefinitionModel();
        $this->manipulations = new DataManipulationModel();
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

        $builder = db_connect()->table('data_analyses')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('description', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->analyses->normalizeRows($rows);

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
            'source_type' => 'required|in_list[database,api,manipulation,analysis]',
            'source_id' => 'required|max_length[36]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $sourceType = (string) $input['source_type'];
        $sourceId = (string) $input['source_id'];

        $sourceError = $this->validateSourceReference($tenantId, $sourceType, $sourceId);
        if ($sourceError !== null) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $sourceError,
            ]);
        }

        foreach (['filters', 'aggregations', 'group_by', 'order_by'] as $jsonField) {
            if (array_key_exists($jsonField, $input) && $input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        $jsonField => [$jsonField . ' must be an array.'],
                    ],
                ]);
            }
        }

        $id = Uuid::v4();

        $this->analyses->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'description' => $this->toNullableString($input['description'] ?? null),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'filters' => $this->analyses->encodeJsonArray($input['filters'] ?? []),
            'aggregations' => $this->analyses->encodeJsonArray($input['aggregations'] ?? []),
            'group_by' => $this->analyses->encodeJsonArray($input['group_by'] ?? []),
            'order_by' => $this->analyses->encodeJsonArray($input['order_by'] ?? []),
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

        $analysis = $this->analyses
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($analysis === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data analysis not found.',
            ]);
        }

        return $this->response->setJSON($this->analyses->normalizeRow($analysis));
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->analyses
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data analysis not found.',
            ]);
        }

        $existing = $this->analyses->normalizeRow($existing);
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'description' => 'permit_empty',
            'source_type' => 'permit_empty|in_list[database,api,manipulation,analysis]',
            'source_id' => 'permit_empty|max_length[36]',
            'is_active' => 'permit_empty',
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

        $nextSourceType = (string) ($input['source_type'] ?? ($existing['source_type'] ?? ''));
        $nextSourceId = (string) ($input['source_id'] ?? ($existing['source_id'] ?? ''));

        if ($nextSourceType !== '' && $nextSourceId !== '') {
            if ($nextSourceType === 'analysis' && $nextSourceId === $id) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'Analysis cannot reference itself as source.',
                ]);
            }

            $sourceError = $this->validateSourceReference($tenantId, $nextSourceType, $nextSourceId);
            if ($sourceError !== null) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => $sourceError,
                ]);
            }
        }

        if (array_key_exists('source_type', $input)) {
            $updateData['source_type'] = $nextSourceType;
        }

        if (array_key_exists('source_id', $input)) {
            $updateData['source_id'] = $nextSourceId;
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        foreach (['filters', 'aggregations', 'group_by', 'order_by'] as $jsonField) {
            if (array_key_exists($jsonField, $input)) {
                if ($input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'errors' => [
                            $jsonField => [$jsonField . ' must be an array.'],
                        ],
                    ]);
                }

                $updateData[$jsonField] = $this->analyses->encodeJsonArray($input[$jsonField] ?? []);
            }
        }

        if ($updateData !== []) {
            $this->analyses->update($id, $updateData);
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

        $existing = $this->analyses
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data analysis not found.',
            ]);
        }

        $this->analyses->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    public function run(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $analysis = $this->analyses
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($analysis === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Data analysis not found.',
            ]);
        }

        $input = $this->readInput();
        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];

        $result = $this->resolver->resolve('analysis', $id, $parameters);

        return $this->response->setJSON([
            'ok' => $result['error'] === null,
            'error' => $result['error'],
            'columns' => $result['columns'],
            'rows' => array_slice($result['rows'], 0, 500),
            'total' => count($result['rows']),
        ]);
    }

    private function validateSourceReference(string $tenantId, string $sourceType, string $sourceId): ?string
    {
        if ($sourceType === 'database') {
            return $this->sources
                ->where('tenant_id', $tenantId)
                ->where('id', $sourceId)
                ->where('deleted_at', null)
                ->first() !== null ? null : 'Database source not found in this tenant.';
        }

        if ($sourceType === 'api') {
            return $this->definitions
                ->where('tenant_id', $tenantId)
                ->where('id', $sourceId)
                ->where('deleted_at', null)
                ->first() !== null ? null : 'API definition not found in this tenant.';
        }

        if ($sourceType === 'manipulation') {
            return $this->manipulations
                ->where('tenant_id', $tenantId)
                ->where('id', $sourceId)
                ->where('deleted_at', null)
                ->first() !== null ? null : 'Data manipulation not found in this tenant.';
        }

        if ($sourceType === 'analysis') {
            return $this->analyses
                ->where('tenant_id', $tenantId)
                ->where('id', $sourceId)
                ->where('deleted_at', null)
                ->first() !== null ? null : 'Data analysis source not found in this tenant.';
        }

        return 'Unsupported source type.';
    }
}
