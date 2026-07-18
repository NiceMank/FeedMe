<?php

namespace App\Policies;

use App\Models\PostComment;
use App\Models\User;

class PostCommentPolicy
{
    /**
     * L'auteur du commentaire ou le propriétaire du post peuvent supprimer.
     */
    public function delete(User $user, PostComment $comment): bool
    {
        return $comment->user_id === $user->id
            || $comment->post->user_id === $user->id;
    }
}
