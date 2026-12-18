<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A run-sheet item inside a booking (Muhurtham, Sadya, Reception …). */
class Event extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    protected $fillable = ['organization_id', 'venue_id', 'booking_id', 'title', 'start_at', 'end_at', 'coordinator', 'notes', 'status'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
