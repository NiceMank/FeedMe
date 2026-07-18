<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedController extends Controller
{
    /**
     * Fil d'actualité : mêmes règles de visibilité et de sérialisation que
     * l'API (le front pagine ensuite via /api/posts?cursor=…).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $posts = Post::query()
            ->with(['user', 'images', 'hashtags'])
            ->withCount(['likes', 'comments'])
            ->withExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $user->id),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->visibleTo($user)
            ->latest()
            ->cursorPaginate(15);

        return Inertia::render('Feed', [
            'posts' => fn () => PostResource::collection($posts)->response()->getData(true),
        ]);
    }
}
