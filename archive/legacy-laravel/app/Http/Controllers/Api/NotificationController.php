<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // GET /notifications — list user notifications
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $query = Notification::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->latest();

        // Filter by read status if provided
        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        return response()->json($query->paginate(20));
    }

    // GET /notifications/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        return response()->json(
            Notification::where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->findOrFail($id)
        );
    }

    // POST /notifications/{id}/mark-as-read
    public function markAsRead(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $notification = Notification::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->findOrFail($id);

        $notification->markAsRead();

        return response()->json($notification->fresh());
    }

    // POST /notifications/mark-all-as-read
    public function markAllAsRead(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        Notification::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read']);
    }

    // GET /notifications/unread-count
    public function unreadCount(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $count = Notification::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    // DELETE /notifications/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        Notification::where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->findOrFail($id)
            ->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
