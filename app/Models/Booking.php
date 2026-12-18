<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    protected $fillable = [
        'reference', 'organization_id', 'venue_id', 'hall_id', 'customer_id', 'event_type_id', 'package_id',
        'created_by', 'source', 'status', 'event_date', 'session', 'start_at', 'end_at', 'block_start_at',
        'block_end_at', 'guests', 'hold_expires_at', 'hall_amount', 'package_amount', 'discount', 'tax_amount',
        'total', 'customer_notes', 'internal_notes', 'confirmed_at', 'confirmed_by', 'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'event_date' => 'date',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'block_start_at' => 'datetime',
            'block_end_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'hall_amount' => 'decimal:2',
            'package_amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'guests' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (! $booking->reference) {
                do {
                    $ref = 'BK-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
                } while (static::withoutGlobalScopes()->where('reference', $ref)->exists());
                $booking->reference = $ref;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'id';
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->orderBy('start_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->latest();
    }

    public function enquiry(): HasOne
    {
        return $this->hasOne(Enquiry::class);
    }

    /** Bookings that currently occupy their slot. */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where($this->qualifyColumn('status'), BookingStatus::Confirmed->value)
                ->orWhere(function (Builder $q) {
                    $q->where($this->qualifyColumn('status'), BookingStatus::Tentative->value)
                        ->where(fn (Builder $q) => $q->whereNull($this->qualifyColumn('hold_expires_at'))
                            ->orWhere($this->qualifyColumn('hold_expires_at'), '>', now()));
                });
        });
    }

    public function isBlocking(): bool
    {
        return $this->status === BookingStatus::Confirmed
            || ($this->status === BookingStatus::Tentative && (! $this->hold_expires_at || $this->hold_expires_at->isFuture()));
    }

    public function paidAmount(): float
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return (float) $payments->sum(fn (Payment $p) => $p->signedAmount());
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total - $this->paidAmount(), 2));
    }

    public function sessionLabel(): string
    {
        if (! $this->session || $this->session === 'custom') {
            return 'Custom slot';
        }

        return $this->hall?->session($this->session)['label'] ?? Str::headline($this->session);
    }

    public function timeRange(): string
    {
        return $this->start_at->format('g:i A').' – '.$this->end_at->format('g:i A');
    }
}
