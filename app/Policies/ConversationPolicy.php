<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Participant actif (n'ayant pas quitté) de la conversation.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->participants()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->exists();
    }

    /**
     * Seul l'owner peut renommer / paramétrer (conversations de groupe).
     */
    public function update(User $user, Conversation $conversation): bool
    {
        return $conversation->participants()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->where('role', 'owner')
            ->exists();
    }

    /**
     * Envoyer un message : participant actif.
     */
    public function send(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
