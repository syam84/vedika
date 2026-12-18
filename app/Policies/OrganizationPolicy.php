<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy extends Policy
{
    public function update(User $user, Organization $organization): bool
    {
        return $user->isOrgAdmin() && (int) $user->organization_id === (int) $organization->id;
    }
}
