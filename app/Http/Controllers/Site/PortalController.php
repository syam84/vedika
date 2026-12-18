<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    /** A customer sees only bookings linked to their own login. */
    public function bookings(Request $request): View
    {
        $bookings = Booking::withoutGlobalScopes()
            ->whereHas('customer', fn ($q) => $q->withoutGlobalScopes()->where('user_id', $request->user()->id))
            ->with([
                'hall' => fn ($q) => $q->withoutGlobalScopes(),
                'venue' => fn ($q) => $q->withoutGlobalScopes(),
                'payments' => fn ($q) => $q->withoutGlobalScopes(),
                'package' => fn ($q) => $q->withoutGlobalScopes(),
                'eventType' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderByDesc('start_at')->get();

        return view('portal.bookings', compact('bookings'));
    }
}
