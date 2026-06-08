<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Mail\NotificationMail;
use Illuminate\Support\Facades\Mail;

/**
 * Service for creating and sending notifications (in-app + email).
 *
 * Usage:
 * $service->notify($user, 'email|in_app|both', 'Title', 'Message', ['context' => 'data']);
 */
class NotificationService
{
    /**
     * Create and send a notification.
     */
    public function notify(
        User $user,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): Notification {
        $notification = Notification::create([
            'tenant_id'    => $user->tenant_id,
            'user_id'      => $user->id,
            'type'         => $type,
            'title'        => $title,
            'message'      => $message,
            'data'         => $data,
            'sent_at'      => now(),
        ]);

        // Send email if type is 'email' or 'both'
        if (in_array($type, ['email', 'both'])) {
            try {
                Mail::to($user->email)->queue(new NotificationMail($notification));
            } catch (\Exception $e) {
                $notification->update(['error_message' => $e->getMessage()]);
            }
        }

        return $notification;
    }

    /**
     * Bulk notify multiple users.
     */
    public function notifyUsers(
        array $users,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): array {
        return array_map(
            fn ($user) => $this->notify($user, $type, $title, $message, $data),
            $users
        );
    }

    /**
     * Notify all active users in a tenant.
     */
    public function notifyTenant(
        string $tenantId,
        string $type = 'in_app',
        string $title = '',
        string $message = '',
        array $data = []
    ): array {
        $users = User::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        return $this->notifyUsers($users->all(), $type, $title, $message, $data);
    }
}
