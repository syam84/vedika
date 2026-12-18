<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['organization_id', 'user_id', 'name', 'email', 'phone', 'address', 'notes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->latest();
    }

    /**
     * Customers are organization-level. Org admins see all of them; venue staff
     * only see customers who booked or enquired at one of their venues.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where('customers.organization_id', $user->organization_id);

        if (! $user->isOrgAdmin()) {
            $ids = $user->accessibleVenueIds();
            $query->where(function (Builder $q) use ($ids) {
                $q->whereHas('bookings', fn (Builder $b) => $b->whereIn('venue_id', $ids))
                    ->orWhereHas('enquiries', fn (Builder $e) => $e->whereIn('venue_id', $ids));
            });
        }

        return $query;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }
}
