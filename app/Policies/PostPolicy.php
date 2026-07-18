<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Un post est visible selon sa confidentialité :
     * public → tous ; friends → auteur + amis ; private → auteur seul.
     */
    public function view(User $user, Post $post): bool
    {
        return match ($post->privacy) {
            'public' => true,
            'friends' => $post->user_id === $user->id || $user->isFriendWith($post->user),
            'private' => $post->user_id === $user->id,
            default => false,
        };
    }

    public function update(User $user, Post $post): bool
    {
        return $post->user_id === $user->id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $post->user_id === $user->id;
    }
}
