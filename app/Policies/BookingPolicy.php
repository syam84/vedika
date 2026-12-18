<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;

class BookingPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->inVenue($user, $booking);
    }

    /** Receptionists may create, but only tentative holds (enforced in the controller). */
    public function create(User $user, Venue $venue): bool
    {
        return $this->inVenue($user, $venue, $venue->id);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->inVenue($user, $booking)
            && $user->hasRole(UserRole::OrgAdmin, UserRole::VenueManager, UserRole::BookingStaff);
    }

    public function confirm(User $user, Booking $booking): bool
    {
        return $this->update($user, $booking);
    }

    public function changePricing(User $user, Booking $booking): bool
    {
        return $this->managesVenue($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->managesVenue($user, $booking);
    }

    public function recordPayment(User $user, Booking $booking): bool
    {
        return $this->managesVenue($user, $booking);
    }

    public function communicate(User $user, Booking $booking): bool
    {
        return $this->inVenue($user, $booking);
    }
}
