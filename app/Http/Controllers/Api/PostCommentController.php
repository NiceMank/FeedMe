<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Post;
use App\Models\PostComment;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class PostCommentController extends Controller
{
    /**
     * Commentaires d'un post (du plus ancien au plus récent).
     */
    public function index(Request $request, Post $post)
    {
        $this->authorize('view', $post);

        return CommentResource::collection(
            $post->comments()
                ->with('user')
                ->oldest()
                ->cursorPaginate(min((int) $request->query('per_page', 20), 50))
        );
    }

    /**
     * Ajouter un commentaire + notification à l'auteur du post.
     */
    public function store(StoreCommentRequest $request, Post $post)
    {
        $this->authorize('view', $post);

        $user = $request->user();

        $comment = $post->comments()->create([
            'content' => $request->validated('content'),
            'user_id' => $user->id,
        ]);

        NotificationService::send(
            $post->user,
            NotificationService::TYPE_COMMENT,
            'Nouveau commentaire',
            "@{$user->username} a commenté votre publication.",
            $post->id,
            $user,
        );

        return CommentResource::make($comment->load('user'))->response()->setStatusCode(201);
    }

    /**
     * Supprimer un commentaire (auteur du commentaire ou du post).
     */
    public function destroy(PostComment $comment)
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
