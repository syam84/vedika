<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Venue extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id', 'name', 'slug', 'description', 'address', 'city', 'state', 'country',
        'postal_code', 'latitude', 'longitude', 'contact_person', 'contact_email', 'contact_phone',
        'operating_hours', 'settings', 'status',
    ];

    protected function casts(): array
    {
        return [
            'operating_hours' => 'array',
            'settings' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Venue $venue) {
            $venue->slug = $venue->slug ?: static::uniqueSlug($venue->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;
        while (static::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function halls(): HasMany
    {
        return $this->hasMany(Hall::class)->orderBy('max_capacity', 'desc');
    }

    public function images(): HasMany
    {
        return $this->hasMany(VenueImage::class)->orderBy('sort_order');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /** Staff assigned to this venue. */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'venue_user')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), 'active');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where($this->qualifyColumn('organization_id'), $user->organization_id);
        if (! $user->isOrgAdmin()) {
            $query->whereIn($this->qualifyColumn('id'), $user->accessibleVenueIds());
        }

        return $query;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    public function holdHours(): int
    {
        return (int) $this->setting('hold_hours', 48);
    }

    public function acceptsOnlineRequests(): bool
    {
        return (bool) $this->setting('online_requests', true);
    }

    public function coverUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    public function location(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ');
    }

    public function mapUrl(): ?string
    {
        if ($this->latitude && $this->longitude) {
            return 'https://www.google.com/maps/search/?api=1&query='.$this->latitude.','.$this->longitude;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->name.' '.$this->city);
    }

    public function hours(): string
    {
        $open = data_get($this->operating_hours, 'open', '08:00');
        $close = data_get($this->operating_hours, 'close', '23:00');

        return date('g:i A', strtotime($open)).' – '.date('g:i A', strtotime($close));
    }
}
