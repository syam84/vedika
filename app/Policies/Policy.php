<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class Policy
{
    /** Inactive accounts can do nothing. */
    public function before(User $user): ?bool
    {
        return $user->is_active === false ? false : null;
    }

    protected function inOrganization(User $user, Model $model): bool
    {
        return $user->isStaff() && (int) $user->organization_id === (int) $model->organization_id;
    }

    protected function inVenue(User $user, Model $model, ?int $venueId = null): bool
    {
        return $this->inOrganization($user, $model) && $user->canAccessVenue($venueId ?? $model->venue_id);
    }

    protected function managesVenue(User $user, Model $model, ?int $venueId = null): bool
    {
        return $this->inVenue($user, $model, $venueId) && $user->hasRole(UserRole::OrgAdmin, UserRole::VenueManager);
    }
}
