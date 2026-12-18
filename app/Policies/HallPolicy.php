<?php

namespace App\Policies;

use App\Models\Hall;
use App\Models\User;
use App\Models\Venue;

class HallPolicy extends Policy
{
    public function view(User $user, Hall $hall): bool
    {
        return $this->inVenue($user, $hall);
    }

    public function create(User $user, Venue $venue): bool
    {
        return $this->managesVenue($user, $venue, $venue->id);
    }

    public function update(User $user, Hall $hall): bool
    {
        return $this->managesVenue($user, $hall);
    }
}
