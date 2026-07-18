<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Centre de notifications.
     */
    public function index(Request $request): Response
    {
        $notifications = $request->user()
            ->notifications()
            ->with('relatedUser')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(30);

        return Inertia::render('Notifications', [
            'notifications' => fn () => NotificationResource::collection($notifications)->response()->getData(true),
        ]);
    }
}
