<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GroupMemberController extends Controller
{
    /**
     * Membres d'un groupe (visibilité identique au groupe).
     */
    public function index(Request $request, Group $group)
    {
        $this->authorize('view', $group);

        $members = $group->members()->with('user')->orderBy('joined_at')->paginate(
            min((int) $request->query('per_page', 30), 100)
        );

        return response()->json([
            'data' => $members->getCollection()->map(fn ($m) => [
                'user' => UserResource::make($m->user),
                'role' => $m->role,
                'joined_at' => $m->joined_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'total' => $members->total(),
            ],
        ]);
    }

    /**
     * Rejoindre un groupe public (transaction : membre + compteur).
     */
    public function store(Request $request, Group $group)
    {
        $user = $request->user();

        if ($group->privacy === 'private') {
            return response()->json([
                'message' => 'Ce groupe est privé : adhésion sur invitation uniquement.',
            ], 403);
        }

        if ($group->isMember($user)) {
            return response()->json(['message' => 'Vous êtes déjà membre de ce groupe.'], 409);
        }

        DB::transaction(function () use ($group, $user) {
            $group->members()->create(['user_id' => $user->id, 'role' => 'member']);
            $group->increment('members_count');
        });

        return response()->json([
            'joined' => true,
            'members_count' => $group->refresh()->members_count,
        ], 201);
    }

    /**
     * Quitter un groupe (l'owner doit d'abord transférer la propriété).
     */
    public function destroy(Request $request, Group $group)
    {
        $user = $request->user();

        $member = $group->members()->where('user_id', $user->id)->first();

        if (! $member) {
            return response()->json(['message' => "Vous n'êtes pas membre de ce groupe."], 404);
        }

        if ($member->role === 'owner') {
            return response()->json([
                'message' => "Le propriétaire ne peut pas quitter le groupe sans supprimer ou transférer la propriété.",
            ], 422);
        }

        DB::transaction(function () use ($member, $group) {
            $member->delete();
            $group->decrement('members_count');
        });

        return response()->json([
            'joined' => false,
            'members_count' => $group->refresh()->members_count,
        ]);
    }

    /**
     * Changer le rôle d'un membre (owner/admin ; jamais sur l'owner).
     */
    public function update(Request $request, Group $group, User $user)
    {
        $this->authorize('manageMembers', $group);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'member'])],
        ]);

        $member = $group->members()->where('user_id', $user->id)->firstOrFail();

        if ($member->role === 'owner') {
            return response()->json(['message' => "Le rôle du propriétaire ne peut pas être modifié."], 422);
        }

        $member->update(['role' => $validated['role']]);

        return response()->json([
            'user' => UserResource::make($user),
            'role' => $member->role,
        ]);
    }

    /**
     * Exclure un membre (owner/admin ; jamais l'owner, jamais soi-même).
     */
    public function remove(Request $request, Group $group, User $user)
    {
        $this->authorize('manageMembers', $group);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Utilisez « Quitter le groupe » pour vous retirer.'], 422);
        }

        $member = $group->members()->where('user_id', $user->id)->firstOrFail();

        if ($member->role === 'owner') {
            return response()->json(['message' => "Le propriétaire ne peut pas être exclu."], 422);
        }

        DB::transaction(function () use ($member, $group) {
            $member->delete();
            $group->decrement('members_count');
        });

        return response()->noContent();
    }
}
