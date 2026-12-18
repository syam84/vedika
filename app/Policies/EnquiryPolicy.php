<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;
use App\Models\Venue;

class EnquiryPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $this->inVenue($user, $enquiry);
    }

    public function create(User $user, Venue $venue): bool
    {
        return $this->inVenue($user, $venue, $venue->id);
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return $this->inVenue($user, $enquiry);
    }
}
