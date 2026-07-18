<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Centre de notifications (plus récentes d'abord).
     */
    public function index(Request $request)
    {
        return NotificationResource::collection(
            $request->user()
                ->notifications()
                ->with('relatedUser')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->cursorPaginate(min((int) $request->query('per_page', 30), 50))
        );
    }

    /**
     * Badge : nombre de notifications non lues.
     */
    public function unreadCount(Request $request)
    {
        return response()->json([
            'unread_count' => $request->user()->notifications()->where('is_read', false)->count(),
        ]);
    }

    /**
     * Marquer une notification comme lue.
     */
    public function markAsRead(Request $request, Notification $notification)
    {
        $this->authorize('update', $notification);

        $notification->update(['is_read' => true]);

        return NotificationResource::make($notification->load('relatedUser'));
    }

    /**
     * Tout marquer comme lu.
     */
    public function markAllAsRead(Request $request)
    {
        $request->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        return response()->noContent();
    }

    /**
     * Supprimer une notification.
     */
    public function destroy(Request $request, Notification $notification)
    {
        $this->authorize('delete', $notification);

        $notification->delete();

        return response()->noContent();
    }
}
