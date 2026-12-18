<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enquiry extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    protected $fillable = [
        'organization_id', 'venue_id', 'hall_id', 'customer_id', 'event_type_id', 'assigned_to', 'booking_id',
        'name', 'email', 'phone', 'event_date', 'guests', 'message', 'source', 'status', 'follow_up_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
            'event_date' => 'date',
            'follow_up_at' => 'datetime',
            'guests' => 'integer',
        ];
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->latest();
    }
}
