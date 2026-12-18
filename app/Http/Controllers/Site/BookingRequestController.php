<?php

namespace App\Http\Controllers\Site;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\BookingSlot;
use App\Services\CustomerResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingRequestController extends Controller
{
    public function store(Request $request, Venue $venue, Hall $hall, BookingService $bookings, CustomerResolver $customers): RedirectResponse
    {
        abort_unless($venue->isActive() && $hall->isActive() && $venue->acceptsOnlineRequests(), 404);

        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:'.now()->addDays($hall->minNoticeDays())->toDateString()],
            'session' => ['required', 'string', Rule::in(collect($hall->sessions())->pluck('key'))],
            'guests' => ['required', 'integer', 'min:'.max(1, $hall->min_guests), 'max:'.$hall->max_capacity],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['required', 'email', 'max:150'],
            // Event type and package must belong to THIS venue's organization / venue.
            'event_type_id' => ['nullable', Rule::exists('event_types', 'id')->where('organization_id', $venue->organization_id)],
            'package_id' => ['nullable', Rule::exists('packages', 'id')->where('venue_id', $venue->id)->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'guests.min' => 'This hall needs at least :min guests.',
            'guests.max' => 'This hall seats up to :max guests.',
        ]);

        $slot = BookingSlot::resolve($hall, $data['date'], $data['session']);
        $customer = $customers->resolve($venue->organization_id, $data, $request->user());

        try {
            $booking = $bookings->create($hall, $customer, $slot, [
                'guests' => $data['guests'],
                'event_type_id' => $data['event_type_id'] ?? EventType::withoutGlobalScopes()->where('organization_id', $venue->organization_id)->value('id'),
                'package_id' => $data['package_id'] ?? null,
                'customer_notes' => $data['notes'] ?? null,
                'source' => 'website',
            ], BookingStatus::Requested, $request->user());
        } catch (BookingConflictException) {
            return back()->withInput()->withErrors(['session' => 'Sorry — that slot was just taken. Please pick another session or date.']);
        }

        return redirect()->to(URL::signedRoute('booking-requests.show', $booking->reference));
    }

    public function show(string $reference): View
    {
        $booking = Booking::withoutGlobalScopes()->where('reference', $reference)
            ->with(['hall' => fn ($q) => $q->withoutGlobalScopes(), 'venue' => fn ($q) => $q->withoutGlobalScopes(), 'package', 'eventType'])
            ->firstOrFail();

        return view('site.booking-received', compact('booking'));
    }
}
