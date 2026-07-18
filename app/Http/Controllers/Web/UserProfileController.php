<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserProfileController extends Controller
{
    /**
     * Profil public /u/{username} : infos + stats + posts visibles.
     */
    public function show(Request $request, User $user): Response
    {
        $viewer = $request->user();

        $isFriend = $viewer->isFriendWith($user);
        $isSelf = $viewer->id === $user->id;
        $isPrivateView = $user->privacy_level === 'private' && ! $isFriend && ! $isSelf;

        $friendship = $isSelf ? null : $viewer->friendshipWith($user);

        $posts = $isPrivateView
            ? null
            : Post::query()
                ->with(['user', 'images', 'hashtags'])
                ->withCount(['likes', 'comments'])
                ->withExists([
                    'likes as is_liked' => fn ($q) => $q->where('user_id', $viewer->id),
                    'saves as is_saved' => fn ($q) => $q->where('user_id', $viewer->id),
                ])
                ->visibleTo($viewer)
                ->where('user_id', $user->id)
                ->latest()
                ->cursorPaginate(12);

        return Inertia::render('Users/Show', [
            'profileUser' => fn () => UserResource::make($user)->resolve(),
            'stats' => [
                'posts_count' => $user->posts()->count(),
                'friends_count' => $isPrivateView ? null : $user->friendsCount(),
            ],
            'viewerRelation' => [
                'is_friend' => $isFriend,
                'is_private_account' => $isPrivateView,
                'friendship_id' => $friendship?->id,
                'friendship_status' => $friendship?->status,
                'friendship_direction' => match (true) {
                    ! $friendship => null,
                    $friendship->requester_id === $viewer->id => 'outgoing',
                    default => 'incoming',
                },
            ],
            'posts' => fn () => $posts
                ? PostResource::collection($posts)->response()->getData(true)
                : null,
            'isOwnProfile' => $isSelf,
        ]);
    }
}
