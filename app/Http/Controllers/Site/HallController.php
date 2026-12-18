<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Venue;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallController extends Controller
{
    public function show(Request $request, Venue $venue, Hall $hall): View
    {
        abort_unless($venue->isActive() && $hall->isActive() && $venue->organization?->isActive(), 404);

        $venue->load(['images', 'packages' => fn ($q) => $q->where('is_active', true)->orderBy('price')]);
        $hall->load('images');

        return view('site.halls.show', [
            'venue' => $venue,
            'hall' => $hall,
            'otherHalls' => $venue->halls()->where('status', 'active')->whereKeyNot($hall->id)->with('images')->get(),
            'eventTypes' => $venue->organization->eventTypes()->where('is_active', true)->orderBy('name')->get(),
            'date' => $request->query('date'),
            'guests' => $request->query('guests'),
        ]);
    }

    public function availability(Request $request, Venue $venue, Hall $hall, AvailabilityService $availability): JsonResponse
    {
        abort_unless($venue->isActive() && $hall->isActive(), 404);
        $data = $request->validate(['date' => ['required', 'date', 'after_or_equal:today']]);

        $sessions = $availability->sessionsFor($hall, $data['date']);

        // Public response exposes status only — never who booked.
        return response()->json([
            'date' => $data['date'],
            'day_status' => $availability->dayStatus($sessions),
            'sessions' => collect($sessions)->map(fn ($s) => [
                'key' => $s['key'], 'label' => $s['label'], 'time' => $s['time'],
                'status' => $s['status'], 'available' => $s['available'],
            ])->values(),
        ]);
    }
}
