<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConversationRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    /**
     * Mes conversations actives, triées par activité récente.
     * NB : unread_count calculé par conversation (≤ 20 par page) — acceptable
     * en V1 ; à optimiser en SQL brut si le volume augmente.
     */
    public function index(Request $request)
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

        return ConversationResource::collection($conversations);
    }

    /**
     * Créer une conversation directe (dédupliquée) ou de groupe.
     */
    public function store(StoreConversationRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        if ($data['type'] === 'direct') {
            $otherId = (int) $data['user_id'];

            $existing = Conversation::query()
                ->where('type', 'direct')
                ->whereHas('participants', fn ($p) => $p->where('user_id', $user->id)->whereNull('left_at'))
                ->whereHas('participants', fn ($p) => $p->where('user_id', $otherId)->whereNull('left_at'))
                ->first();

            if ($existing) {
                return ConversationResource::make(
                    $existing->load(['participants.user', 'lastMessage.sender'])
                );
            }

            $conversation = DB::transaction(function () use ($user, $otherId) {
                $conversation = new Conversation(['type' => 'direct']);
                $conversation->created_by = $user->id;
                $conversation->save();

                $conversation->participants()->create(['user_id' => $user->id, 'role' => 'owner']);
                $conversation->participants()->create(['user_id' => $otherId, 'role' => 'member']);

                return $conversation;
            });

            return ConversationResource::make(
                $conversation->load(['participants.user', 'lastMessage.sender'])
            )->response()->setStatusCode(201);
        }

        // Conversation de groupe.
        $participantIds = collect($data['participant_ids'])->unique()->values();

        $conversation = DB::transaction(function () use ($user, $data, $participantIds) {
            $conversation = new Conversation(['type' => 'group', 'name' => $data['name']]);
            $conversation->created_by = $user->id;
            $conversation->save();

            $conversation->participants()->create(['user_id' => $user->id, 'role' => 'owner']);

            foreach ($participantIds as $participantId) {
                $conversation->participants()->create(['user_id' => $participantId, 'role' => 'member']);
            }

            return $conversation;
        });

        return ConversationResource::make(
            $conversation->load(['participants.user', 'lastMessage.sender'])
        )->response()->setStatusCode(201);
    }

    /**
     * Fil de messages (paginé du plus récent) + marquage automatique comme lu.
     */
    public function show(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $user = $request->user();

        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->cursorPaginate(min((int) $request->query('per_page', 30), 50));

        $conversation->markReadBy($user);

        $conversation->load(['participants.user', 'lastMessage.sender']);

        return MessageResource::collection($messages)->additional([
            'conversation' => ConversationResource::make($conversation),
        ]);
    }

    /**
     * Renommer une conversation de groupe (owner uniquement).
     */
    public function update(Request $request, Conversation $conversation)
    {
        $this->authorize('update', $conversation);

        if ($conversation->type !== 'group') {
            return response()->json([
                'message' => 'Seules les conversations de groupe peuvent être renommées.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $conversation->update(['name' => $validated['name']]);

        return ConversationResource::make($conversation->load(['participants.user', 'lastMessage.sender']));
    }

    /**
     * Quitter la conversation (soft leave : left_at).
     */
    public function destroy(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->participants()
            ->where('user_id', $request->user()->id)
            ->whereNull('left_at')
            ->update(['left_at' => now()]);

        return response()->noContent();
    }

    /**
     * Marquer tous les messages de la conversation comme lus.
     */
    public function markAsRead(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->markReadBy($request->user());

        return response()->noContent();
    }
}
