<?php

namespace App\Services;

use App\Libraries\Uuid;
use App\Models\NotificationModel;
use App\Models\UserModel;

class NotificationService
{
    private NotificationModel $notifications;
    private UserModel $users;

    public function __construct(?NotificationModel $notifications = null, ?UserModel $users = null)
    {
        $this->notifications = $notifications ?? new NotificationModel();
        $this->users = $users ?? new UserModel();
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function notify(
        array $user,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): array {
        $notificationId = Uuid::v4();

        $this->notifications->insert([
            'id' => $notificationId,
            'tenant_id' => $user['tenant_id'] ?? null,
            'user_id' => $user['id'] ?? null,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $this->notifications->encodeData($data),
            'sent_at' => date('Y-m-d H:i:s'),
        ]);

        $notification = $this->notifications->find($notificationId) ?? [];
        $notification = $this->notifications->normalizeRow($notification) ?? [];

        if (in_array($type, ['email', 'both'], true)) {
            $emailAddress = (string) ($user['email'] ?? '');

            if ($emailAddress !== '') {
                $this->sendEmailNotification($notificationId, $emailAddress, $title, $message);
                $notification = $this->notifications->find($notificationId) ?? [];
                $notification = $this->notifications->normalizeRow($notification) ?? [];
            }
        }

        return $notification;
    }

    /**
     * @param list<array<string, mixed>> $users
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    public function notifyUsers(
        array $users,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): array {
        $notifications = [];

        foreach ($users as $user) {
            if (! is_array($user)) {
                continue;
            }

            $notifications[] = $this->notify($user, $type, $title, $message, $data);
        }

        return $notifications;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    public function notifyTenant(
        string $tenantId,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): array {
        $users = $this->users
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->findAll();

        return $this->notifyUsers($users, $type, $title, $message, $data);
    }

    private function sendEmailNotification(string $notificationId, string $emailAddress, string $title, string $message): void
    {
        try {
            $email = service('email');
            $email->setTo($emailAddress);
            $email->setSubject($title === '' ? 'Notification' : $title);
            $email->setMessage($message);

            if (! $email->send()) {
                $this->notifications->update($notificationId, [
                    'error_message' => trim((string) $email->printDebugger(['headers'])),
                ]);
            }
        } catch (\Throwable $exception) {
            $this->notifications->update($notificationId, [
                'error_message' => $exception->getMessage(),
            ]);
        }
    }
}
