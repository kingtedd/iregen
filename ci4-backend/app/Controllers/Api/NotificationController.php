<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\NotificationModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class NotificationController extends ApiBaseController
{
    private NotificationModel $notifications;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->notifications = new NotificationModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(200, (int) ($this->request->getGet('per_page') ?? 20)));
        $offset = ($page - 1) * $perPage;
        $unreadOnly = $this->toBool($this->request->getGet('unread_only'), false);

        $builder = db_connect()->table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId);

        if ($unreadOnly) {
            $builder->where('read_at', null);
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->notifications->normalizeRows($rows);

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    public function store()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $currentUserId = (int) $context['user']['id'];
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'type' => 'permit_empty|in_list[email,in_app,both]',
            'title' => 'required|max_length[255]',
            'message' => 'required',
            'user_id' => 'permit_empty|integer',
            'sent_at' => 'permit_empty',
            'read_at' => 'permit_empty',
            'error_message' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (isset($input['data']) && $input['data'] !== null && ! is_array($input['data'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'data' => ['data must be an object or array.'],
                ],
            ]);
        }

        $targetUserId = isset($input['user_id']) ? (int) $input['user_id'] : $currentUserId;

        $userExists = db_connect()->table('users')
            ->where('id', $targetUserId)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults() > 0;

        if (! $userExists) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => 'Target user not found in this tenant.',
            ]);
        }

        $id = Uuid::v4();

        $this->notifications->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'user_id' => $targetUserId,
            'type' => (string) ($input['type'] ?? 'in_app'),
            'title' => (string) $input['title'],
            'message' => (string) $input['message'],
            'data' => $this->notifications->encodeData($input['data'] ?? []),
            'sent_at' => $this->toNullableString($input['sent_at'] ?? null),
            'read_at' => $this->toNullableString($input['read_at'] ?? null),
            'error_message' => $this->toNullableString($input['error_message'] ?? null),
        ]);

        return $this->show($id, 201);
    }

    public function show(string $id, int $statusCode = 200)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        $item = $this->notifications
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if ($item === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification not found.',
            ]);
        }

        return $this->response->setStatusCode($statusCode)->setJSON($this->notifications->normalizeRow($item));
    }

    public function markAsRead(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        $item = $this->notifications
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if ($item === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification not found.',
            ]);
        }

        $this->notifications->update($id, [
            'read_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->show($id);
    }

    public function markAllAsRead()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        db_connect()->table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('read_at', null)
            ->set(['read_at' => date('Y-m-d H:i:s')])
            ->update();

        return $this->response->setJSON([
            'message' => 'All notifications marked as read',
        ]);
    }

    public function unreadCount()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        $count = (int) db_connect()->table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('read_at', null)
            ->countAllResults();

        return $this->response->setJSON([
            'unread_count' => $count,
        ]);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        $item = $this->notifications
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if ($item === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Notification not found.',
            ]);
        }

        $this->notifications->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }
}
