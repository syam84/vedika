<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isOrgAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isOrgAdmin();
    }

    public function update(User $user, User $member): bool
    {
        return $user->isOrgAdmin() && (int) $member->organization_id === (int) $user->organization_id;
    }
}
