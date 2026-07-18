<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Recherche d'utilisateurs (?q=) — jamais de liste exhaustive exposée.
     */
    public function index(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $users = User::query()
            ->where('is_active', true)
            ->whereKeyNot($request->user()->id)
            ->when($q !== '', function ($query) use ($q) {
                $needle = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';

                $query->where(function ($s) use ($needle) {
                    $s->whereRaw("LOWER(username) LIKE ? ESCAPE '\\'", [$needle])
                        ->orWhereRaw("LOWER(first_name) LIKE ? ESCAPE '\\'", [$needle])
                        ->orWhereRaw("LOWER(last_name) LIKE ? ESCAPE '\\'", [$needle]);
                });
            })
            ->orderBy('username')
            ->paginate(min((int) $request->query('per_page', 20), 50));

        return UserResource::collection($users);
    }

    /**
     * Profil public d'un utilisateur, respectueux de privacy_level.
     */
    public function show(Request $request, User $user)
    {
        $viewer = $request->user();

        $isFriend = $viewer->isFriendWith($user);
        $isSelf = $viewer->id === $user->id;
        $isPrivateView = $user->privacy_level === 'private' && ! $isFriend && ! $isSelf;

        $friendship = $isSelf ? null : $viewer->friendshipWith($user);

        return response()->json([
            'user' => UserResource::make($user),
            'stats' => [
                'posts_count' => $user->posts()->count(),
                'friends_count' => $isPrivateView ? null : $user->friendsCount(),
            ],
            'viewer' => [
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
        ]);
    }
}
