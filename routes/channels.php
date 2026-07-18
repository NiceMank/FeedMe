<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

/*
 * Canal temps réel d'une conversation : réservé à ses participants actifs.
 */
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    return Conversation::query()
        ->whereKey($conversationId)
        ->whereHas(
            'participants',
            fn ($p) => $p->where('user_id', $user->id)->whereNull('left_at')
        )
        ->exists();
});

/*
 * Canal personnel : notifications in-app temps réel.
 */
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
