<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Friendship;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class FriendshipController extends Controller
{
    /**
     * Mes amis + demandes reçues + demandes envoyées.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $friends = User::query()->whereIn('id', $user->friendIdsQuery())->get();

        $incoming = $user->receivedFriendRequests()
            ->where('status', 'pending')
            ->with('requester')
            ->oldest()
            ->get();

        $outgoing = $user->sentFriendRequests()
            ->where('status', 'pending')
            ->with('addressee')
            ->oldest()
            ->get();

        return response()->json([
            'friends' => UserResource::collection($friends),
            'incoming_requests' => $incoming->map(fn ($f) => [
                'friendship_id' => $f->id,
                'user' => UserResource::make($f->requester),
                'created_at' => $f->created_at?->toIso8601String(),
            ])->values(),
            'outgoing_requests' => $outgoing->map(fn ($f) => [
                'friendship_id' => $f->id,
                'user' => UserResource::make($f->addressee),
                'created_at' => $f->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Envoyer une demande d'ami.
     */
    public function store(Request $request, User $user)
    {
        $me = $request->user();

        if ($user->id === $me->id) {
            return response()->json(['message' => 'Impossible de vous ajouter vous-même.'], 422);
        }

        $existing = $me->friendshipWith($user);

        if ($existing) {
            if ($existing->status === 'blocked') {
                return response()->json(['message' => 'Action impossible.'], 403);
            }

            if ($existing->status === 'pending') {
                return response()->json(['message' => 'Une demande est déjà en attente.'], 409);
            }

            if ($existing->status === 'accepted') {
                return response()->json(['message' => 'Vous êtes déjà amis.'], 409);
            }

            // declined → on relance une demande propre.
            $existing->update([
                'requester_id' => $me->id,
                'addressee_id' => $user->id,
                'status' => 'pending',
            ]);

            $friendship = $existing;
        } else {
            $friendship = Friendship::create([
                'requester_id' => $me->id,
                'addressee_id' => $user->id,
                'status' => 'pending',
            ]);
        }

        NotificationService::send(
            $user,
            NotificationService::TYPE_FRIEND_REQUEST,
            "Demande d'ami",
            "@{$me->username} souhaite devenir votre ami.",
            $friendship->id,
            $me,
        );

        return response()->json([
            'friendship_id' => $friendship->id,
            'status' => 'pending',
        ], 201);
    }

    /**
     * Accepter une demande reçue.
     */
    public function accept(Request $request, Friendship $friendship)
    {
        $me = $request->user();

        if ($friendship->addressee_id !== $me->id || $friendship->status !== 'pending') {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $friendship->update(['status' => 'accepted']);

        NotificationService::send(
            $friendship->requester,
            NotificationService::TYPE_FRIEND_ACCEPT,
            "Demande acceptée",
            "@{$me->username} a accepté votre demande d'ami.",
            $friendship->id,
            $me,
        );

        return response()->json(['friendship_id' => $friendship->id, 'status' => 'accepted']);
    }

    /**
     * Décliner une demande reçue.
     */
    public function decline(Request $request, Friendship $friendship)
    {
        $me = $request->user();

        if ($friendship->addressee_id !== $me->id || $friendship->status !== 'pending') {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $friendship->update(['status' => 'declined']);

        return response()->json(['friendship_id' => $friendship->id, 'status' => 'declined']);
    }

    /**
     * Retirer un ami / annuler une demande (par l'un des deux participants).
     */
    public function destroy(Request $request, Friendship $friendship)
    {
        $me = $request->user();

        if (! in_array($me->id, [$friendship->requester_id, $friendship->addressee_id], true)) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $friendship->delete();

        return response()->noContent();
    }
}
