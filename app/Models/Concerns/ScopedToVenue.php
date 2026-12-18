<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Models\Venue;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Venue-level access control for venue-owned records (halls, bookings, payments …).
 */
trait ScopedToVenue
{
    public static function bootScopedToVenue(): void
    {
        static::creating(function ($model) {
            if (! $model->venue_id) {
                return;
            }
            $venueOrg = Venue::withoutGlobalScopes()->whereKey($model->venue_id)->value('organization_id');
            if ($venueOrg === null) {
                throw new LogicException('Unknown venue.');
            }
            if (empty($model->organization_id)) {
                $model->organization_id = $venueOrg;
            } elseif ((int) $model->organization_id !== (int) $venueOrg) {
                throw new LogicException('Venue does not belong to this organization.');
            }
        });
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** Only rows in the user's organization AND in venues the user may access. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where($this->qualifyColumn('organization_id'), $user->organization_id);

        if (! $user->isOrgAdmin()) {
            $query->whereIn($this->qualifyColumn('venue_id'), $user->accessibleVenueIds());
        }

        return $query;
    }

    /** Apply the admin venue selector (no-op when "All venues" is selected). */
    public function scopeInSelectedVenue(Builder $query): Builder
    {
        if ($venueId = app(TenantContext::class)->venueId()) {
            $query->where($this->qualifyColumn('venue_id'), $venueId);
        }

        return $query;
    }
}
