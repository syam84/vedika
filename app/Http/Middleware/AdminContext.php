<?php

namespace App\Http\Middleware;

use App\Models\Venue;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin area guard: staff only, active organization, sets tenant + venue selector.
 */
class AdminContext
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('portal.bookings');
        }

        $organization = $user->organization;
        abort_unless($user->is_active !== false && $organization?->isActive(), 403, 'Your account or organization is inactive.');

        $this->tenant->set($user->organization_id);

        $venues = Venue::query()->visibleTo($user)->orderBy('name')->get(['id', 'name', 'city', 'slug', 'status', 'organization_id']);

        // The selection lives in the session but is re-validated on every request.
        $selected = (int) $request->session()->get('admin.venue_id');
        if ($selected && ! $venues->contains('id', $selected)) {
            $selected = 0;
            $request->session()->forget('admin.venue_id');
        }
        if (! $selected && ! $user->isOrgAdmin() && $venues->count() === 1) {
            $selected = $venues->first()->id;
        }
        $this->tenant->selectVenue($selected ?: null);

        View::share([
            'currentOrganization' => $organization,
            'accessibleVenues' => $venues,
            'selectedVenue' => $selected ? $venues->firstWhere('id', $selected) : null,
        ]);

        return $next($request);
    }
}
