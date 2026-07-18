<?php

namespace App\Observers;

use App\Models\Post;
use App\Services\HashtagService;

/**
 * Synchronise les hashtags quel que soit le canal de création/modification
 * (API, factories, seeders) — garantit la cohérence de post_hashtags et
 * des compteurs d'usage.
 */
class PostObserver
{
    public function created(Post $post): void
    {
        HashtagService::sync($post);
    }

    public function updated(Post $post): void
    {
        if ($post->wasChanged('content')) {
            HashtagService::sync($post);
        }
    }
}
