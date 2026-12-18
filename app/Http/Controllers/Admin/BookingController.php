<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\Package;
use App\Models\Venue;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\BookingSlot;
use App\Services\CustomerResolver;
use App\Services\PricingService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'hall_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
            'when' => ['nullable', Rule::in(['upcoming', 'past', 'all'])],
        ]);
        $when = $filters['when'] ?? 'upcoming';

        $bookings = Booking::query()->visibleTo($request->user())->inSelectedVenue()
            ->with(['hall:id,name', 'venue:id,name', 'customer:id,name,phone', 'eventType:id,name', 'payments:id,booking_id,amount,type'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['hall_id'] ?? null, fn ($q, $h) => $q->where('hall_id', $h))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('event_date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('event_date', '<=', $d))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('reference', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))))
            ->when($when === 'upcoming', fn ($q) => $q->where('end_at', '>=', now())->orderBy('start_at'))
            ->when($when === 'past', fn ($q) => $q->where('end_at', '<', now())->orderByDesc('start_at'))
            ->when($when === 'all', fn ($q) => $q->orderByDesc('start_at'))
            ->paginate(15)->withQueryString();

        $halls = Hall::query()->visibleTo($request->user())->inSelectedVenue()->orderBy('name')->get(['id', 'name', 'venue_id']);

        return view('admin.bookings.index', compact('bookings', 'halls', 'filters', 'when'));
    }

    public function create(Request $request, TenantContext $tenant): View
    {
        $user = $request->user();
        $enquiry = $request->filled('enquiry')
            ? Enquiry::query()->visibleTo($user)->with('customer')->findOrFail($request->integer('enquiry'))
            : null;

        $booking = new Booking([
            'guests' => $enquiry?->guests,
            'event_type_id' => $enquiry?->event_type_id,
            'status' => $user->isReceptionist() ? BookingStatus::Tentative : BookingStatus::Confirmed,
        ]);
        $booking->venue_id = $enquiry?->venue_id ?? $tenant->venueId();
        $booking->hall_id = $enquiry?->hall_id;
        $booking->event_date = $enquiry?->event_date ?? $request->query('date');

        return view('admin.bookings.form', $this->formData($request, $booking) + ['enquiry' => $enquiry]);
    }

    public function store(Request $request, CustomerResolver $customers): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);

        $hall = Hall::query()->visibleTo($user)->findOrFail($data['hall_id']);
        $this->authorize('create', [Booking::class, $hall->venue]);

        $status = BookingStatus::from($data['status']);
        if ($user->isReceptionist()) {
            $status = BookingStatus::Tentative; // receptionists can only place holds
        }
        if (! ($user->isOrgAdmin() || $user->isVenueManager())) {
            $data['discount'] = 0; // only managers may discount
        }

        $slot = BookingSlot::resolve($hall, $data['event_date'], $data['session'], $data['start_time'] ?? null, $data['end_time'] ?? null);
        $customer = $customers->resolve($user->organization_id, [
            'name' => $data['customer_name'], 'email' => $data['customer_email'] ?? null, 'phone' => $data['customer_phone'],
        ]);

        try {
            $booking = $this->bookings->create($hall, $customer, $slot, $data + ['source' => $data['source'] ?? 'admin'], $status, $user);
        } catch (BookingConflictException $e) {
            return back()->withInput()->withErrors(['session' => $e->getMessage()]);
        }

        if (! empty($data['enquiry_id'])) {
            Enquiry::query()->visibleTo($user)->whereKey($data['enquiry_id'])
                ->update(['status' => EnquiryStatus::Converted->value, 'booking_id' => $booking->id, 'customer_id' => $customer->id]);
        }

        return redirect()->route('admin.bookings.show', $booking)->with('status', "Booking {$booking->reference} created.");
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load(['hall', 'venue', 'customer', 'eventType', 'package', 'creator', 'confirmer',
            'events', 'payments.recorder', 'communications.user', 'enquiry']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function edit(Request $request, Booking $booking): View
    {
        $this->authorize('update', $booking);
        $booking->load('customer');

        return view('admin.bookings.form', $this->formData($request, $booking) + ['enquiry' => null]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        $data = $this->validated($request, $booking);

        $hall = Hall::query()->where('venue_id', $booking->venue_id)->findOrFail($data['hall_id']);
        if (! $request->user()->can('changePricing', $booking)) {
            unset($data['discount']);
        }

        $slot = BookingSlot::resolve($hall, $data['event_date'], $data['session'], $data['start_time'] ?? null, $data['end_time'] ?? null);

        try {
            $this->bookings->reschedule($booking, $hall, $slot, $data, $request->user());
        } catch (BookingConflictException $e) {
            return back()->withInput()->withErrors(['session' => $e->getMessage()]);
        }

        return redirect()->route('admin.bookings.show', $booking)->with('status', 'Booking updated.');
    }

    public function transition(Request $request, Booking $booking): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', Rule::in(['hold', 'confirm', 'complete', 'cancel'])], 'reason' => ['nullable', 'string', 'max:255']]);
        $user = $request->user();

        $this->authorize(match ($action['action']) {
            'cancel', 'complete' => 'cancel',
            default => 'confirm',
        }, $booking);

        try {
            match ($action['action']) {
                'hold' => $this->bookings->hold($booking, $user),
                'confirm' => $this->bookings->confirm($booking, $user),
                'complete' => $this->bookings->complete($booking, $user),
                'cancel' => $this->bookings->cancel($booking, $user, $action['reason'] ?? null),
            };
        } catch (BookingConflictException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Booking '.$booking->fresh()->status->label().'.');
    }

    /** Admin availability check: sessions + price for a hall on a date. */
    public function availability(Request $request, AvailabilityService $availability, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'hall_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'guests' => ['nullable', 'integer', 'min:1'],
            'package_id' => ['nullable', 'integer'],
            'ignore' => ['nullable', 'integer'],
            'session' => ['nullable', 'string'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ]);

        $hall = Hall::query()->visibleTo($request->user())->with('organization')->findOrFail($data['hall_id']);
        $sessions = $availability->sessionsFor($hall, $data['date']);

        $quote = null;
        $conflict = null;
        if (! empty($data['session'])) {
            try {
                $slot = BookingSlot::resolve($hall, $data['date'], $data['session'], $data['start_time'] ?? null, $data['end_time'] ?? null);
                $package = ! empty($data['package_id']) ? Package::query()->where('venue_id', $hall->venue_id)->find($data['package_id']) : null;
                $quote = $pricing->quote($hall, $slot, (int) ($data['guests'] ?? max(1, $hall->min_guests)), $package);
                $availability->assertAvailable($hall, $slot->start, $slot->end, $data['ignore'] ?? null);
            } catch (BookingConflictException $e) {
                $conflict = $e->getMessage();
            } catch (\Illuminate\Validation\ValidationException $e) {
                $conflict = collect($e->errors())->flatten()->first();
            }
        }

        return response()->json([
            'sessions' => array_values(array_map(fn ($s) => collect($s)->only(['key', 'label', 'time', 'status', 'available', 'start', 'end'])->all(), $sessions)),
            'quote' => $quote,
            'conflict' => $conflict,
            'hall' => ['capacity' => $hall->max_capacity, 'min' => $hall->min_guests, 'setup' => $hall->setup_minutes, 'cleanup' => $hall->cleanup_minutes],
        ]);
    }

    private function validated(Request $request, ?Booking $booking = null): array
    {
        $user = $request->user();

        return $request->validate([
            'hall_id' => ['required', 'integer'],
            'event_date' => ['required', 'date'],
            'session' => ['required', 'string', 'max:30'],
            'start_time' => ['nullable', 'required_if:session,custom', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:session,custom', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'min:1', 'max:20000'],
            'event_type_id' => ['nullable', Rule::exists('event_types', 'id')->where('organization_id', $user->organization_id)],
            'package_id' => ['nullable', 'integer'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ] + ($booking ? [] : [
            'status' => ['required', Rule::in([BookingStatus::Tentative->value, BookingStatus::Confirmed->value])],
            'source' => ['nullable', Rule::in(['admin', 'phone', 'walk_in', 'website'])],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'enquiry_id' => ['nullable', 'integer'],
        ]));
    }

    private function formData(Request $request, Booking $booking): array
    {
        $user = $request->user();
        $venues = Venue::query()->visibleTo($user)->active()->orderBy('name')->get(['id', 'name', 'organization_id']);
        $venueIds = $venues->pluck('id');

        return [
            'booking' => $booking,
            'venues' => $venues,
            'halls' => Hall::query()->whereIn('venue_id', $venueIds)->active()->orderByDesc('max_capacity')->get()
                ->map(fn (Hall $h) => [
                    'id' => $h->id, 'venue_id' => $h->venue_id, 'name' => $h->name,
                    'capacity' => $h->max_capacity, 'min' => $h->min_guests, 'type' => $h->space_type->label(),
                    'price' => $h->priceLabel(), 'sessions' => $h->sessions(),
                ])->values(),
            'packages' => Package::query()->whereIn('venue_id', $venueIds)->where('is_active', true)->orderBy('price')->get()
                ->map(fn (Package $p) => ['id' => $p->id, 'venue_id' => $p->venue_id, 'name' => $p->name, 'price' => $p->priceLabel()])->values(),
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'canDiscount' => $user->isOrgAdmin() || $user->isVenueManager(),
        ];
    }
}
