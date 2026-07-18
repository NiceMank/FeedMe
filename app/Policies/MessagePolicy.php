<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * Seul l'expéditeur peut supprimer son message.
     */
    public function delete(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id;
    }
}
