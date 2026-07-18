<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    /**
     * Page d'un post (commentaires chargés par le composant via l'API).
     */
    public function show(Request $request, Post $post): Response
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $post->load(['user', 'images', 'hashtags'])
            ->loadCount(['likes', 'comments'])
            ->loadExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $user->id),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $user->id),
            ]);

        return Inertia::render('Posts/Show', [
            'post' => fn () => PostResource::make($post)->resolve(),
        ]);
    }
}
