<?php

namespace App\Services;

use App\Models\Hashtag;
use App\Models\Post;

final class HashtagService
{
    /**
     * Extrait les noms de hashtags (#xxx) d'un contenu, en minuscules, dédupliqués.
     *
     * @return list<string>
     */
    public static function extract(?string $content): array
    {
        if (! $content) {
            return [];
        }

        preg_match_all('/#([\p{L}\p{N}_]+)/u', mb_strtolower($content), $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Synchronise la table de liaison post_hashtags avec le contenu actuel
     * du post et maintient les compteurs d'usage.
     */
    public static function sync(Post $post): void
    {
        $wanted = self::extract($post->content);
        $current = $post->hashtags()->get()->keyBy('name');

        // Retirer ceux qui ne sont plus présents.
        foreach ($current as $name => $tag) {
            if (! in_array($name, $wanted, true)) {
                $post->hashtags()->detach($tag->id);
                $tag->decrement('usage_count');
            }
        }

        // Ajouter les nouveaux.
        foreach ($wanted as $name) {
            if (! $current->has($name)) {
                $tag = Hashtag::firstOrCreate(['name' => $name]);
                $post->hashtags()->attach($tag->id);
                $tag->increment('usage_count');
            }
        }
    }
}
