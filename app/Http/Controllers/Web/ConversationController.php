<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConversationController extends Controller
{
    /**
     * Liste de mes conversations (avec unread_count).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->whereHas('participants', fn ($p) => $p->where('user_id', $user->id)->whereNull('left_at'))
            ->with(['participants.user', 'lastMessage.sender'])
            ->orderByDesc('last_activity')
            ->cursorPaginate(20);

        $conversations->getCollection()->each(function ($conversation) use ($user) {
            $conversation->unread_count = $conversation->unreadCountFor($user);
        });

        return Inertia::render('Messages/Index', [
            'conversations' => fn () => ConversationResource::collection($conversations)->response()->getData(true),
        ]);
    }

    /**
     * Fil de discussion : messages récents + marquage comme lu.
     */
    public function show(Request $request, Conversation $conversation): Response
    {
        $this->authorize('view', $conversation);

        $user = $request->user();

        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->cursorPaginate(30);

        $conversation->markReadBy($user);

        $conversation->load(['participants.user', 'lastMessage.sender']);

        return Inertia::render('Messages/Show', [
            'conversation' => fn () => ConversationResource::make($conversation)->resolve(),
            'messages' => fn () => MessageResource::collection($messages)->response()->getData(true),
        ]);
    }
}
