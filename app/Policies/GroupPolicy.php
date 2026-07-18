<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    /**
     * Groupe public : visible par tous. Groupe privé : membres uniquement.
     */
    public function view(User $user, Group $group): bool
    {
        return $group->privacy === 'public' || $group->isMember($user);
    }

    /**
     * Owner et admins peuvent modifier le groupe.
     */
    public function update(User $user, Group $group): bool
    {
        return in_array($group->roleOf($user), ['owner', 'admin'], true);
    }

    /**
     * Seul l'owner peut supprimer le groupe.
     */
    public function delete(User $user, Group $group): bool
    {
        return $group->roleOf($user) === 'owner';
    }

    /**
     * Gestion des membres (changement de rôle, exclusion).
     */
    public function manageMembers(User $user, Group $group): bool
    {
        return in_array($group->roleOf($user), ['owner', 'admin'], true);
    }
}
