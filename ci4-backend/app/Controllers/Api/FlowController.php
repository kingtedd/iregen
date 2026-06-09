<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\FlowTemplateModel;
use App\Services\FlowOrchestrationService;
use App\Services\ZabbixFlowService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class FlowController extends ApiBaseController
{
    private FlowOrchestrationService $orchestrationService;
    private ZabbixFlowService $flowService;
    private FlowTemplateModel $templates;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->orchestrationService = new FlowOrchestrationService();
        $this->flowService = new ZabbixFlowService();
        $this->templates = new FlowTemplateModel();
    }

    public function listTemplates()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(200, (int) ($this->request->getGet('per_page') ?? 200)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('flow_templates')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('flow_key', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('updated_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(static function (array $item): array {
            unset($item['template_payload']);
            return $item;
        }, $this->templates->normalizeRows($rows));

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    public function showTemplate(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $template = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($template === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Flow template not found.',
            ]);
        }

        return $this->response->setJSON($this->templates->normalizeRow($template));
    }

    public function storeTemplate()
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
            'flow_key' => 'permit_empty|max_length[120]',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $payloadError = $this->validateTemplatePayload($input['template_payload'] ?? null);
        if ($payloadError !== null) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $payloadError,
            ]);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $existing = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Flow template with the same name already exists.',
            ]);
        }

        $id = Uuid::v4();
        $payload = is_array($input['template_payload']) ? $input['template_payload'] : [];
        $flowKey = trim((string) ($input['flow_key'] ?? ($payload['flow_key'] ?? 'generic-orchestration')));

        $this->templates->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => $name,
            'flow_key' => $flowKey !== '' ? $flowKey : 'generic-orchestration',
            'template_payload' => $this->templates->encodePayload($payload),
            'created_by' => $userId,
        ]);

        return $this->showTemplate($id);
    }

    public function updateTemplate(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Flow template not found.',
            ]);
        }

        $existing = $this->templates->normalizeRow($existing);
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'flow_key' => 'permit_empty|max_length[120]',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (array_key_exists('template_payload', $input)) {
            $payloadError = $this->validateTemplatePayload($input['template_payload']);
            if ($payloadError !== null) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => $payloadError,
                ]);
            }
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $nextName = trim((string) $input['name']);
            $nameConflict = $this->templates
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->where('id !=', $id)
                ->where('name', $nextName)
                ->first();

            if ($nameConflict !== null) {
                return $this->response->setStatusCode(409)->setJSON([
                    'message' => 'Flow template with the same name already exists.',
                ]);
            }

            $updateData['name'] = $nextName;
        }

        if (array_key_exists('template_payload', $input)) {
            $payload = is_array($input['template_payload']) ? $input['template_payload'] : [];
            $updateData['template_payload'] = $this->templates->encodePayload($payload);

            if (! array_key_exists('flow_key', $input)) {
                $candidateFlowKey = trim((string) ($payload['flow_key'] ?? ''));
                if ($candidateFlowKey !== '') {
                    $updateData['flow_key'] = $candidateFlowKey;
                }
            }
        }

        if (array_key_exists('flow_key', $input)) {
            $nextFlowKey = trim((string) $input['flow_key']);
            if ($nextFlowKey === '' && is_array($existing['template_payload'] ?? null)) {
                $nextFlowKey = trim((string) (($existing['template_payload']['flow_key'] ?? 'generic-orchestration')));
            }

            $updateData['flow_key'] = $nextFlowKey !== '' ? $nextFlowKey : 'generic-orchestration';
        }

        if ($updateData !== []) {
            $this->templates->update($id, $updateData);
        }

        return $this->showTemplate($id);
    }

    public function destroyTemplate(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Flow template not found.',
            ]);
        }

        $this->templates->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    public function runOrchestration()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $input = $this->readInput();

        try {
            $run = $this->orchestrationService->run($tenantId, $userId, $input);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->response->setStatusCode(201)->setJSON($run);
    }

    public function testStep()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        try {
            $result = $this->orchestrationService->testSingleStep($tenantId, $input);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->response->setJSON($result);
    }

    public function runZabbixHostItemGraph()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $input = $this->readInput();

        try {
            $run = $this->flowService->runHostItemGraphFlow($tenantId, $userId, $input);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->response->setStatusCode(201)->setJSON($run);
    }

    public function showRun(string $runId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $run = $this->orchestrationService->getRun($tenantId, $runId);

        if ($run === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Flow run not found.',
            ]);
        }

        return $this->response->setJSON($run);
    }

    public function getRunTemp(string $runId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $snapshotKey = trim((string) ($this->request->getGet('key') ?? ''));

        if ($snapshotKey === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => 'Query param key is required.',
            ]);
        }

        $itemRef = $this->toNullableString($this->request->getGet('item_ref'));
        $limit = max(1, min(500, (int) ($this->request->getGet('limit') ?? 50)));

        $rows = $this->orchestrationService->getSnapshots($tenantId, $runId, $snapshotKey, $itemRef, $limit);

        return $this->response->setJSON([
            'data' => $rows,
            'count' => count($rows),
        ]);
    }

    public function destroyRun(string $runId)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $deleted = $this->orchestrationService->deleteRun($tenantId, $runId);

        if (! $deleted) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Flow run not found.',
            ]);
        }

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    private function validateTemplatePayload(mixed $payload): ?string
    {
        if (! is_array($payload) || $payload === []) {
            return 'template_payload must be a non-empty JSON object.';
        }

        $steps = $payload['steps'] ?? null;
        if (! is_array($steps) || $steps === []) {
            return 'template_payload.steps must be a non-empty array.';
        }

        return null;
    }
}
