<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\GroupMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    /**
     * Groupes publics + les miens (?filter=mine), recherche ?q=.
     */
    public function index(Request $request): Response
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

        $paginator = $query->paginate(12);

        $roles = GroupMember::query()
            ->where('user_id', $user->id)
            ->whereIn('group_id', $paginator->getCollection()->pluck('id'))
            ->get()
            ->keyBy('group_id');

        $paginator->getCollection()->each(function ($group) use ($roles) {
            $group->is_member = $roles->has($group->id);
            $group->my_role = $roles->get($group->id)?->role;
        });

        return Inertia::render('Groups/Index', [
            'groups' => fn () => GroupResource::collection($paginator)->response()->getData(true),
            'filters' => ['filter' => $request->query('filter', ''), 'q' => $request->query('q', '')],
        ]);
    }

    /**
     * Détail d'un groupe (membres chargés via l'API).
     */
    public function show(Request $request, Group $group): Response
    {
        $this->authorize('view', $group);

        $group->load('creator');
        $group->is_member = $group->isMember($request->user());
        $group->my_role = $group->roleOf($request->user());

        return Inertia::render('Groups/Show', [
            'group' => fn () => GroupResource::make($group)->resolve(),
        ]);
    }
}
