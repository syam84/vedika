<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /** Central organization calendar (all accessible venues). */
    public function index(Request $request): View
    {
        return view('admin.calendar.index', $this->viewData($request->user(), null));
    }

    /** Individual venue calendar. */
    public function venue(Request $request, Venue $venue): View
    {
        $this->authorize('view', $venue);

        return view('admin.calendar.index', $this->viewData($request->user(), $venue));
    }

    public function events(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'venue_id' => ['nullable', 'integer'],
            'hall_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
        ]);

        // Filters from the browser are only ever narrowing, and are re-checked here.
        if (! empty($data['venue_id'])) {
            abort_unless($user->canAccessVenue((int) $data['venue_id']), 403);
        }

        $bookings = Booking::query()->visibleTo($user)
            ->when($data['venue_id'] ?? null, fn ($q, $v) => $q->where('venue_id', $v))
            ->when($data['hall_id'] ?? null, fn ($q, $h) => $q->where('hall_id', $h))
            ->when($data['status'] ?? null,
                fn ($q, $s) => $q->where('status', $s),
                fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value))
            ->where('start_at', '<', $data['end'])->where('end_at', '>', $data['start'])
            ->with(['hall:id,name', 'venue:id,name', 'customer:id,name', 'eventType:id,name'])
            ->get()
            ->map(fn (Booking $b) => [
                'id' => 'b'.$b->id,
                'title' => $b->hall->name.' · '.$b->customer->name,
                'start' => $b->start_at->toIso8601String(),
                'end' => $b->end_at->toIso8601String(),
                'url' => route('admin.bookings.show', $b),
                'backgroundColor' => $b->status->color(),
                'borderColor' => $b->status->color(),
                'textColor' => in_array($b->status, [BookingStatus::Requested], true) ? '#3d2e00' : '#ffffff',
                'extendedProps' => [
                    'venue' => $b->venue->name, 'status' => $b->status->label(),
                    'guests' => $b->guests, 'event' => $b->eventType?->name, 'reference' => $b->reference,
                ],
            ]);

        $blocked = BlockedDate::query()->visibleTo($user)
            ->when($data['venue_id'] ?? null, fn ($q, $v) => $q->where('venue_id', $v))
            ->when($data['hall_id'] ?? null, fn ($q, $h) => $q->where(fn ($q) => $q->whereNull('hall_id')->orWhere('hall_id', $h)))
            ->where('starts_at', '<', $data['end'])->where('ends_at', '>', $data['start'])
            ->with(['hall:id,name', 'venue:id,name'])->get()
            ->flatMap(fn (BlockedDate $d) => [
                ['id' => 'x'.$d->id, 'start' => $d->starts_at->toIso8601String(), 'end' => $d->ends_at->toIso8601String(),
                    'display' => 'background', 'backgroundColor' => '#e2e8f0'],
                ['id' => 'xl'.$d->id, 'title' => 'Blocked · '.($d->hall?->name ?? $d->venue->name.' (all halls)').($d->reason ? ' — '.$d->reason : ''),
                    'start' => $d->starts_at->toIso8601String(), 'end' => $d->ends_at->toIso8601String(),
                    'backgroundColor' => '#f1f5f9', 'borderColor' => '#cbd5e1', 'textColor' => '#475569',
                    'extendedProps' => ['blocked' => true]],
            ]);

        return response()->json($bookings->concat($blocked)->values());
    }

    private function viewData($user, ?Venue $venue): array
    {
        $halls = Hall::query()->visibleTo($user)
            ->when($venue, fn ($q) => $q->where('venue_id', $venue->id))
            ->orderBy('name')->get(['id', 'name', 'venue_id']);

        return [
            'venue' => $venue,
            'halls' => $halls,
            'statuses' => BookingStatus::options(),
        ];
    }
}
