<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Venue $venue): bool
    {
        return $this->inOrganization($user, $venue) && $user->canAccessVenue($venue);
    }

    public function create(User $user): bool
    {
        return $user->isOrgAdmin();
    }

    /** Edit details, images, packages, blocked dates, settings. */
    public function update(User $user, Venue $venue): bool
    {
        return $this->managesVenue($user, $venue, $venue->id);
    }

    /** Activate/deactivate and assign staff: organization admins only. */
    public function administer(User $user, Venue $venue): bool
    {
        return $user->isOrgAdmin() && $this->inOrganization($user, $venue);
    }
}
