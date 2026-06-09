<?php

namespace App\Controllers\Api;

use App\Models\NotificationTemplateModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class NotificationTemplateController extends ApiBaseController
{
    private NotificationTemplateModel $templates;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->templates = new NotificationTemplateModel();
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

        $builder = db_connect()->table('notification_templates')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('subject', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->templates->normalizeRows($rows);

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
            'subject' => 'required|max_length[255]',
            'body_html' => 'required',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (isset($input['recipients']) && ! is_array($input['recipients'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['recipients' => ['recipients must be an array.']],
            ]);
        }

        if (isset($input['cc_recipients']) && ! is_array($input['cc_recipients'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['cc_recipients' => ['cc_recipients must be an array.']],
            ]);
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'tenant_id' => $tenantId,
            'name' => trim($input['name']),
            'subject' => trim($input['subject']),
            'body_html' => $input['body_html'],
            'recipients' => json_encode($input['recipients'] ?? []),
            'cc_recipients' => json_encode($input['cc_recipients'] ?? []),
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'created_by_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $db = db_connect();
        $db->table('notification_templates')->insert($data);
        $id = (int) $db->insertID();

        $row = $db->table('notification_templates')->where('id', $id)->get()->getRowArray();

        return $this->response->setStatusCode(201)->setJSON([
            'data' => $this->templates->normalizeRow($row),
        ]);
    }

    public function show(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('notification_templates')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification template not found.',
            ]);
        }

        return $this->response->setJSON([
            'data' => $this->templates->normalizeRow($row),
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

        $existing = db_connect()->table('notification_templates')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification template not found.',
            ]);
        }

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'subject' => 'permit_empty|max_length[255]',
            'body_html' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = ['updated_at' => date('Y-m-d H:i:s')];

        if (isset($input['name'])) {
            $updateData['name'] = trim($input['name']);
        }
        if (isset($input['subject'])) {
            $updateData['subject'] = trim($input['subject']);
        }
        if (isset($input['body_html'])) {
            $updateData['body_html'] = $input['body_html'];
        }
        if (isset($input['recipients'])) {
            $updateData['recipients'] = is_array($input['recipients']) ? json_encode($input['recipients']) : $input['recipients'];
        }
        if (isset($input['cc_recipients'])) {
            $updateData['cc_recipients'] = is_array($input['cc_recipients']) ? json_encode($input['cc_recipients']) : $input['cc_recipients'];
        }
        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], true) ? 1 : 0;
        }

        db_connect()->table('notification_templates')
            ->where('id', $id)
            ->update($updateData);

        $row = db_connect()->table('notification_templates')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'data' => $this->templates->normalizeRow($row),
        ]);
    }

    public function destroy(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = db_connect()->table('notification_templates')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification template not found.',
            ]);
        }

        db_connect()->table('notification_templates')
            ->where('id', $id)
            ->update(['deleted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON([
            'message' => 'Notification template deleted.',
        ]);
    }

    public function test(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = db_connect()->table('notification_templates')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification template not found.',
            ]);
        }

        $template = $this->templates->normalizeRow($existing);

        // TODO: Actually send test email
        // For now, return preview data
        return $this->response->setJSON([
            'message' => 'Test notification prepared (email sending not yet implemented).',
            'data' => [
                'subject' => $template['subject'],
                'recipients' => $template['recipients'],
                'cc_recipients' => $template['cc_recipients'],
                'body_preview' => substr($template['body_html'], 0, 500),
            ],
        ]);
    }
}
