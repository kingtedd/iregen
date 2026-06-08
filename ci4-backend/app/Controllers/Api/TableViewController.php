<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ApiDefinitionModel;
use App\Models\DataAnalysisModel;
use App\Models\DataManipulationModel;
use App\Models\DataSourceModel;
use App\Models\TableViewModel;
use App\Services\SourceResolverService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class TableViewController extends ApiBaseController
{
    private TableViewModel $views;
    private DataSourceModel $sources;
    private ApiDefinitionModel $definitions;
    private DataManipulationModel $manipulations;
    private DataAnalysisModel $analyses;
    private SourceResolverService $resolver;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->views = new TableViewModel();
        $this->sources = new DataSourceModel();
        $this->definitions = new ApiDefinitionModel();
        $this->manipulations = new DataManipulationModel();
        $this->analyses = new DataAnalysisModel();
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

        $builder = db_connect()->table('table_views')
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

        $items = $this->views->normalizeRows($rows);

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

        foreach (['columns', 'styling', 'default_filters'] as $jsonField) {
            if (array_key_exists($jsonField, $input) && $input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        $jsonField => [$jsonField . ' must be an array.'],
                    ],
                ]);
            }
        }

        $id = Uuid::v4();

        $this->views->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'description' => $this->toNullableString($input['description'] ?? null),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'columns' => $this->views->encodeJsonArray($input['columns'] ?? []),
            'styling' => $this->views->encodeJsonArray($input['styling'] ?? []),
            'default_filters' => $this->views->encodeJsonArray($input['default_filters'] ?? []),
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

        $view = $this->views
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($view === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Table view not found.',
            ]);
        }

        return $this->response->setJSON($this->views->normalizeRow($view));
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->views
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Table view not found.',
            ]);
        }

        $existing = $this->views->normalizeRow($existing);
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'description' => 'permit_empty',
            'source_type' => 'permit_empty|in_list[database,api,manipulation,analysis]',
            'source_id' => 'permit_empty|max_length[36]',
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

        foreach (['columns', 'styling', 'default_filters'] as $jsonField) {
            if (array_key_exists($jsonField, $input)) {
                if ($input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'errors' => [
                            $jsonField => [$jsonField . ' must be an array.'],
                        ],
                    ]);
                }

                $updateData[$jsonField] = $this->views->encodeJsonArray($input[$jsonField] ?? []);
            }
        }

        if ($updateData !== []) {
            $this->views->update($id, $updateData);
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

        $existing = $this->views
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Table view not found.',
            ]);
        }

        $this->views->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    public function data(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $view = $this->views
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($view === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Table view not found.',
            ]);
        }

        $view = $this->views->normalizeRow($view);

        $input = $this->readInput();
        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];

        $result = $this->resolver->resolve((string) $view['source_type'], (string) $view['source_id'], $parameters);

        if ($result['error'] !== null) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok' => false,
                'error' => $result['error'],
            ]);
        }

        $rows = $result['rows'];
        $columnsConfig = is_array($view['columns'] ?? null) ? $view['columns'] : [];

        $columns = $columnsConfig !== []
            ? $columnsConfig
            : array_map(
                static fn (string $key): array => [
                    'key' => $key,
                    'label' => ucwords(str_replace('_', ' ', $key)),
                ],
                $result['columns']
            );

        return $this->response->setJSON([
            'ok' => true,
            'columns' => $columns,
            'rows' => $rows,
            'total' => count($rows),
            'styling' => $view['styling'] ?? [],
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
                ->first() !== null ? null : 'Data analysis not found in this tenant.';
        }

        return 'Unsupported source type.';
    }
}
