<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\GroupMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GroupController extends Controller
{
    /**
     * Groupes visibles : publics, ou ceux dont je suis membre.
     * Filtres : ?q= (recherche), ?filter=mine.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        $query = Group::query()->with('creator')->orderByDesc('created_at');

        if ($request->query('filter') === 'mine') {
            $query->whereHas('members', fn ($m) => $m->where('user_id', $user->id));
        } else {
            $query->where(function ($g) use ($user) {
                $g->where('privacy', 'public')
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
            });
        }

        if ($q !== '') {
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.$q.'%']);
        }

        $paginator = $query->paginate(min((int) $request->query('per_page', 20), 50));

        $this->attachViewerMembership($paginator->getCollection(), $user->id);

        return GroupResource::collection($paginator);
    }

    /**
     * Créer un groupe : le créateur devient owner, compteur initialisé.
     */
    public function store(StoreGroupRequest $request)
    {
        $user = $request->user();

        $group = DB::transaction(function () use ($request, $user) {
            $group = new Group(
                $request->safe()->only(['name', 'description', 'privacy']) + ['privacy' => 'public']
            );
            $group->created_by = $user->id;
            $group->members_count = 1;

            if ($request->hasFile('cover_image')) {
                $group->cover_image = $request->file('cover_image')->store('covers', 'uploads');
            }

            $group->save();

            $group->members()->create(['user_id' => $user->id, 'role' => 'owner']);

            return $group;
        });

        $group->load('creator');
        $group->is_member = true;
        $group->my_role = 'owner';

        return GroupResource::make($group)->response()->setStatusCode(201);
    }

    /**
     * Afficher un groupe (public, ou privé si membre).
     */
    public function show(Request $request, Group $group)
    {
        $this->authorize('view', $group);

        $group->load('creator');
        $group->is_member = $group->isMember($request->user());
        $group->my_role = $group->roleOf($request->user());

        return GroupResource::make($group);
    }

    /**
     * Modifier un groupe (owner/admin).
     */
    public function update(UpdateGroupRequest $request, Group $group)
    {
        $this->authorize('update', $group);

        $group->fill($request->safe()->only(['name', 'description', 'privacy']));

        if ($request->hasFile('cover_image')) {
            if ($group->cover_image) {
                Storage::disk('uploads')->delete($group->cover_image);
            }

            $group->cover_image = $request->file('cover_image')->store('covers', 'uploads');
        }

        $group->save();
        $group->load('creator');
        $group->is_member = $group->isMember($request->user());
        $group->my_role = $group->roleOf($request->user());

        return GroupResource::make($group);
    }

    /**
     * Supprimer un groupe (owner uniquement) — cascade sur les membres.
     */
    public function destroy(Request $request, Group $group)
    {
        $this->authorize('delete', $group);

        if ($group->cover_image) {
            Storage::disk('uploads')->delete($group->cover_image);
        }

        $group->delete();

        return response()->noContent();
    }

    /**
     * Renseigne is_member / my_role pour une collection de groupes
     * avec une seule requête (évite le N+1).
     */
    private function attachViewerMembership($groups, int $userId): void
    {
        if ($groups->isEmpty()) {
            return;
        }

        $roles = GroupMember::query()
            ->where('user_id', $userId)
            ->whereIn('group_id', $groups->pluck('id'))
            ->get()
            ->keyBy('group_id');

        $groups->each(function ($group) use ($roles) {
            $group->is_member = $roles->has($group->id);
            $group->my_role = $roles->get($group->id)?->role;
        });
    }
}
