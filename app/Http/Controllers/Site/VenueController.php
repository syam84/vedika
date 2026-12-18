<?php

namespace App\Http\Controllers\Site;

use App\Enums\SpaceType;
use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\VenueSearch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request, VenueSearch $search): View
    {
        $filters = $request->validate([
            'location' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date', 'after_or_equal:today'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'type' => ['nullable', Rule::enum(SpaceType::class)],
        ]);

        $venues = $search->search($filters);

        return view('site.venues.index', [
            'venues' => $venues,
            'filters' => $filters,
            'cities' => $search->cities(),
            'hallCount' => $venues->sum(fn ($v) => $v->halls->count()),
        ]);
    }

    public function show(Request $request, Venue $venue): View
    {
        abort_unless($venue->isActive() && $venue->organization?->isActive(), 404);

        $venue->load([
            'images',
            'halls' => fn ($q) => $q->where('status', 'active'),
            'halls.images',
            'packages' => fn ($q) => $q->where('is_active', true)->orderBy('price'),
            'organization',
        ]);

        $eventTypes = $venue->organization->eventTypes()->where('is_active', true)->orderBy('name')->get();

        return view('site.venues.show', compact('venue', 'eventTypes') + ['query' => $request->only('date', 'guests')]);
    }
}
