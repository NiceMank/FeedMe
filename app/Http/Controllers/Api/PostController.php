<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Jobs\ProcessPostImage;
use App\Models\Post;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /**
     * Feed : posts visibles par le viewer (public + amis + soi-même),
     * avec filtres optionnels : ?user_id=, ?hashtag=, ?saved=1.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Post::query()
            ->with(['user', 'images', 'hashtags'])
            ->withCount(['likes', 'comments'])
            ->withExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $user->id),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->visibleTo($user)
            ->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        if ($request->boolean('saved')) {
            $query->whereHas('saves', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($hashtag = $request->query('hashtag')) {
            $query->whereHas('hashtags', fn ($q) => $q->where('name', mb_strtolower(trim((string) $hashtag))));
        }

        return PostResource::collection(
            $query->cursorPaginate(min((int) $request->query('per_page', 15), 50))
        );
    }

    /**
     * Créer un post (contenu et/ou jusqu'à 5 images) + extraction des hashtags.
     */
    public function store(StorePostRequest $request)
    {
        $user = $request->user();

        $post = DB::transaction(function () use ($request, $user) {
            $post = new Post(
                $request->safe()->only(['content', 'privacy']) + ['privacy' => 'public']
            );
            $post->user_id = $user->id;
            $post->save();

            foreach ($request->file('images', []) as $file) {
                $path = $file->store("posts/{$post->id}", 'uploads');

                $post->images()->create([
                    'url' => Storage::disk('uploads')->url($path),
                    'alt_text' => $post->content ? str()->limit($post->content, 80, '') : null,
                ]);

                // Redimensionnement asynchrone (file « database »).
                ProcessPostImage::dispatch('uploads', $path);
            }

            // Les hashtags sont synchronisés par le PostObserver (event created).

            return $post;
        });

        $post->load(['user', 'images', 'hashtags'])->loadCount(['likes', 'comments']);

        return PostResource::make($post)->response()->setStatusCode(201);
    }

    /**
     * Afficher un post (respect de la confidentialité).
     */
    public function show(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $post->load(['user', 'images', 'hashtags'])
            ->loadCount(['likes', 'comments'])
            ->loadExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $user->id),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $user->id),
            ]);

        return PostResource::make($post);
    }

    /**
     * Modifier un post (auteur uniquement) + resynchronisation des hashtags.
     */
    public function update(UpdatePostRequest $request, Post $post)
    {
        $this->authorize('update', $post);

        $post->fill($request->safe()->only(['content', 'privacy']));
        $post->save(); // resynchronisation hashtags via le PostObserver (updated)

        $post->refresh()->load(['user', 'images', 'hashtags'])->loadCount(['likes', 'comments']);

        return PostResource::make($post);
    }

    /**
     * Supprimer un post (soft delete, auteur uniquement).
     */
    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->noContent();
    }

    /**
     * Toggle like + notification à l'auteur.
     */
    public function like(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $liked = DB::transaction(function () use ($post, $user) {
            $existing = $post->likes()->where('user_id', $user->id)->first();

            if ($existing) {
                $existing->delete();

                return false;
            }

            $post->likes()->create(['user_id' => $user->id]);

            NotificationService::send(
                $post->user,
                NotificationService::TYPE_LIKE,
                'Nouveau like',
                "@{$user->username} a aimé votre publication.",
                $post->id,
                $user,
            );

            return true;
        });

        return response()->json([
            'liked' => $liked,
            'likes_count' => $post->likes()->count(),
        ]);
    }

    /**
     * Toggle sauvegarde (bookmarks personnels, pas de notification).
     */
    public function save(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $existing = $post->saves()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            $post->saves()->create(['user_id' => $user->id]);
            $saved = true;
        }

        return response()->json(['saved' => $saved]);
    }

    /**
     * Partager un post (toggle) + notification à l'auteur.
     */
    public function share(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $shared = DB::transaction(function () use ($post, $user) {
            $existing = $post->shares()->where('user_id', $user->id)->first();

            if ($existing) {
                $existing->delete();

                return false;
            }

            $post->shares()->create(['user_id' => $user->id]);

            NotificationService::send(
                $post->user,
                NotificationService::TYPE_SHARE,
                'Publication partagée',
                "@{$user->username} a partagé votre publication.",
                $post->id,
                $user,
            );

            return true;
        });

        return response()->json([
            'shared' => $shared,
            'shares_count' => $post->shares()->count(),
        ]);
    }
}
