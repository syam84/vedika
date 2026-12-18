<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    public const METHODS = ['upi' => 'UPI', 'cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque'];

    public const TYPES = ['advance' => 'Advance', 'installment' => 'Installment', 'final' => 'Final settlement', 'refund' => 'Refund'];

    protected $fillable = [
        'organization_id', 'venue_id', 'booking_id', 'amount', 'type', 'method', 'reference', 'paid_at',
        'recorded_by', 'notes',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function signedAmount(): float
    {
        return $this->type === 'refund' ? -(float) $this->amount : (float) $this->amount;
    }
}
