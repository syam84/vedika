<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'organization_id', 'role', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    /** Per-instance cache of venue ids this user may access. */
    protected ?array $venueIdsCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** Venues explicitly assigned to this staff member. */
    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'venue_user')->withTimestamps();
    }

    public function customerProfiles(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->role instanceof UserRole && $this->role->isStaff() && $this->organization_id !== null;
    }

    public function isOrgAdmin(): bool
    {
        return $this->role === UserRole::OrgAdmin && $this->organization_id !== null;
    }

    public function isVenueManager(): bool
    {
        return $this->role === UserRole::VenueManager;
    }

    public function isReceptionist(): bool
    {
        return $this->role === UserRole::Receptionist;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer || $this->role === null;
    }

    /**
     * Venue ids the user may access — always derived server-side.
     * Org admins: every venue of their organization. Others: their assignments,
     * still constrained to their own organization.
     *
     * @return array<int,int>
     */
    public function accessibleVenueIds(): array
    {
        if ($this->venueIdsCache !== null) {
            return $this->venueIdsCache;
        }

        if (! $this->isStaff()) {
            return $this->venueIdsCache = [];
        }

        $ids = $this->isOrgAdmin()
            ? Venue::withoutGlobalScopes()->where('organization_id', $this->organization_id)->pluck('id')
            : $this->venues()->withoutGlobalScopes()->where('venues.organization_id', $this->organization_id)->pluck('venues.id');

        return $this->venueIdsCache = $ids->map(fn ($id) => (int) $id)->all();
    }

    public function canAccessVenue(Venue|int|null $venue): bool
    {
        if ($venue === null) {
            return false;
        }
        $id = $venue instanceof Venue ? $venue->id : $venue;

        return in_array((int) $id, $this->accessibleVenueIds(), true);
    }

    public function flushVenueCache(): void
    {
        $this->venueIdsCache = null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }
}
