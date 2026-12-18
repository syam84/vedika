<?php

namespace App\Support;

use App\Models\User;

/**
 * The organization (tenant) and admin-selected venue for the current request.
 *
 * The organization is NEVER taken from the browser. It is either set explicitly
 * (queued jobs, console commands, tests) or derived from the authenticated staff
 * user while serving an /admin route. Public pages run unscoped so the
 * marketplace can list venues from every active organization.
 */
class TenantContext
{
    protected ?int $organizationId = null;

    protected ?int $venueId = null;

    public function set(?int $organizationId): void
    {
        $this->organizationId = $organizationId;
    }

    public function id(): ?int
    {
        if ($this->organizationId !== null) {
            return $this->organizationId;
        }

        // Resolved lazily so it already applies during route-model binding.
        $request = request();
        if ($request && $request->is('admin', 'admin/*')) {
            $user = auth()->user();
            if ($user instanceof User && $user->isStaff()) {
                return (int) $user->organization_id;
            }
        }

        return null;
    }

    public function selectVenue(?int $venueId): void
    {
        $this->venueId = $venueId;
    }

    /** Venue chosen in the admin venue selector (null = all accessible venues). */
    public function venueId(): ?int
    {
        return $this->venueId;
    }

    public function forget(): void
    {
        $this->organizationId = null;
        $this->venueId = null;
    }
}
