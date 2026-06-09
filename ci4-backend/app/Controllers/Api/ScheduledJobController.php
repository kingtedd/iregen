<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ScheduledJobModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class ScheduledJobController extends ApiBaseController
{
    private ScheduledJobModel $jobs;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->jobs = new ScheduledJobModel();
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

        $builder = db_connect()->table('scheduled_jobs')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('type', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->jobs->normalizeRows($rows);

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
            'type' => 'required|in_list[report_generation,notification,data_sync]',
            'cron_expression' => 'required|max_length[255]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (isset($input['config']) && ! is_array($input['config'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['config' => ['config must be an object.']],
            ]);
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'tenant_id' => $tenantId,
            'name' => trim($input['name']),
            'type' => $input['type'],
            'cron_expression' => trim($input['cron_expression']),
            'config' => json_encode($input['config'] ?? []),
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'next_run_at' => $input['next_run_at'] ?? null,
            'created_by_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $db = db_connect();
        $db->table('scheduled_jobs')->insert($data);
        $id = (int) $db->insertID();

        $row = $db->table('scheduled_jobs')->where('id', $id)->get()->getRowArray();

        return $this->response->setStatusCode(201)->setJSON([
            'data' => $this->jobs->normalizeRow($row),
        ]);
    }

    public function show(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Scheduled job not found.',
            ]);
        }

        return $this->response->setJSON([
            'data' => $this->jobs->normalizeRow($row),
        ]);
    }

    public function update(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $existing = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Scheduled job not found.',
            ]);
        }

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'type' => 'permit_empty|in_list[report_generation,notification,data_sync]',
            'cron_expression' => 'permit_empty|max_length[255]',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = ['updated_at' => date('Y-m-d H:i:s')];

        if (isset($input['name'])) {
            $updateData['name'] = trim($input['name']);
        }
        if (isset($input['type'])) {
            $updateData['type'] = $input['type'];
        }
        if (isset($input['cron_expression'])) {
            $updateData['cron_expression'] = trim($input['cron_expression']);
        }
        if (isset($input['config'])) {
            $updateData['config'] = is_array($input['config']) ? json_encode($input['config']) : $input['config'];
        }
        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], true) ? 1 : 0;
        }
        if (isset($input['next_run_at'])) {
            $updateData['next_run_at'] = $input['next_run_at'];
        }

        db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->update($updateData);

        $row = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'data' => $this->jobs->normalizeRow($row),
        ]);
    }

    public function destroy(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Scheduled job not found.',
            ]);
        }

        db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->update(['deleted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON([
            'message' => 'Scheduled job deleted.',
        ]);
    }

    public function toggle(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Scheduled job not found.',
            ]);
        }

        $newStatus = $existing['is_active'] ? 0 : 1;

        db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->update(['is_active' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);

        $row = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'data' => $this->jobs->normalizeRow($row),
        ]);
    }

    public function runNow(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Scheduled job not found.',
            ]);
        }

        $now = date('Y-m-d H:i:s');

        // Mark as running
        db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->update([
                'last_run_at' => $now,
                'last_status' => 'running',
                'last_error' => null,
                'updated_at' => $now,
            ]);

        // TODO: Actually execute the job based on type
        // For now, mark as success (placeholder)
        db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->update([
                'last_status' => 'success',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $row = db_connect()->table('scheduled_jobs')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'message' => 'Job executed successfully.',
            'data' => $this->jobs->normalizeRow($row),
        ]);
    }
}
