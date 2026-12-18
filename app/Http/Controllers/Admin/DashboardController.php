<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard, TenantContext $tenant): View
    {
        return view('admin.dashboard', $dashboard->build($request->user(), $tenant->venueId()));
    }

    /** Venue selector: "All venues" (null) or one venue the user can access. */
    public function switchVenue(Request $request): RedirectResponse
    {
        $venueId = $request->integer('venue_id') ?: null;

        if ($venueId) {
            abort_unless($request->user()->canAccessVenue($venueId), 403);
            $request->session()->put('admin.venue_id', $venueId);
        } elseif ($request->user()->isOrgAdmin() || count($request->user()->accessibleVenueIds()) > 1) {
            $request->session()->forget('admin.venue_id');
        }

        return back();
    }
}
