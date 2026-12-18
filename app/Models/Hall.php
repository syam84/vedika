<?php

namespace App\Models;

use App\Enums\PricingType;
use App\Enums\SpaceType;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Hall extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    public const DEFAULT_SESSIONS = [
        ['key' => 'morning', 'label' => 'Morning', 'start' => '08:00', 'end' => '14:00'],
        ['key' => 'evening', 'label' => 'Evening', 'start' => '16:00', 'end' => '22:00'],
        ['key' => 'full_day', 'label' => 'Full day', 'start' => '08:00', 'end' => '22:00'],
    ];

    protected $fillable = [
        'organization_id', 'venue_id', 'name', 'slug', 'description', 'max_capacity', 'min_guests',
        'space_type', 'base_price', 'pricing_type', 'hourly_rate', 'facilities', 'setup_minutes',
        'cleanup_minutes', 'operating_hours', 'booking_rules', 'status',
    ];

    /** Transient availability for a searched date (not persisted). */
    public ?array $availabilityForDate = null;

    protected function casts(): array
    {
        return [
            'space_type' => SpaceType::class,
            'pricing_type' => PricingType::class,
            'facilities' => 'array',
            'operating_hours' => 'array',
            'booking_rules' => 'array',
            'base_price' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'max_capacity' => 'integer',
            'min_guests' => 'integer',
            'setup_minutes' => 'integer',
            'cleanup_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Hall $hall) {
            if (! $hall->slug) {
                $base = Str::slug($hall->name);
                $slug = $base;
                $i = 2;
                while (static::withoutGlobalScopes()->where('venue_id', $hall->venue_id)->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $hall->slug = $slug;
            }
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(HallImage::class)->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function rule(string $key, mixed $default = null): mixed
    {
        return data_get($this->booking_rules, $key, $default);
    }

    /** @return array<int,array{key:string,label:string,start:string,end:string}> */
    public function sessions(): array
    {
        $sessions = $this->rule('sessions');

        return is_array($sessions) && count($sessions) ? array_values($sessions) : self::DEFAULT_SESSIONS;
    }

    public function session(string $key): ?array
    {
        return collect($this->sessions())->firstWhere('key', $key);
    }

    public function fullDayMultiplier(): float
    {
        return (float) $this->rule('full_day_multiplier', 1.7);
    }

    public function minNoticeDays(): int
    {
        return (int) $this->rule('min_notice_days', 1);
    }

    /** @return array<int,string> */
    public function facilityList(): array
    {
        return array_values(array_filter((array) $this->facilities));
    }

    public function coverUrl(): ?string
    {
        return $this->images->first()?->url() ?? $this->venue?->coverUrl();
    }

    public function priceLabel(): string
    {
        if ($this->pricing_type === PricingType::Hourly && $this->hourly_rate) {
            return Format::inr($this->hourly_rate).' / hour';
        }

        return Format::inr($this->base_price).' / session';
    }

    public function capacityLabel(): string
    {
        return ($this->min_guests ? Format::number($this->min_guests).'–' : 'Up to ').Format::number($this->max_capacity).' guests';
    }
}
