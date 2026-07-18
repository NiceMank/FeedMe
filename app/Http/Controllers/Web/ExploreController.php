<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Hashtag;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExploreController extends Controller
{
    /**
     * Page Découvrir : hashtags tendances (la recherche se fait via /api/users).
     */
    public function index(): Response
    {
        return Inertia::render('Explore', [
            'trending' => fn () => Hashtag::query()
                ->where('usage_count', '>', 0)
                ->orderByDesc('usage_count')
                ->limit(20)
                ->get(['name', 'usage_count']),
        ]);
    }

    /**
     * Posts publics (et visibles) d'un hashtag.
     */
    public function hashtag(Request $request, string $name): Response
    {
        $user = $request->user();

        $hashtag = Hashtag::query()->where('name', mb_strtolower($name))->firstOrFail();

        $posts = Post::query()
            ->with(['user', 'images', 'hashtags'])
            ->withCount(['likes', 'comments'])
            ->withExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $user->id),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->visibleTo($user)
            ->whereHas('hashtags', fn ($q) => $q->where('hashtags.id', $hashtag->id))
            ->latest()
            ->cursorPaginate(15);

        return Inertia::render('Hashtag', [
            'tagName' => $hashtag->name,
            'usageCount' => $hashtag->usage_count,
            'posts' => fn () => PostResource::collection($posts)->response()->getData(true),
        ]);
    }
}
