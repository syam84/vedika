<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\VenueSearch;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(VenueSearch $search): View
    {
        $featured = Venue::query()->active()
            ->whereHas('organization', fn ($q) => $q->where('status', 'active'))
            ->with('images')
            ->withCount(['halls' => fn ($q) => $q->where('status', 'active')])
            ->withMin(['halls' => fn ($q) => $q->where('status', 'active')], 'base_price')
            ->withMax(['halls' => fn ($q) => $q->where('status', 'active')], 'max_capacity')
            ->orderBy('name')->limit(6)->get();

        // "Next 15 February" — used for the example search chip.
        $demoDate = now()->setDate(now()->year, 2, 15);
        if ($demoDate->isPast()) {
            $demoDate->addYear();
        }

        return view('site.home', ['featured' => $featured, 'cities' => $search->cities(), 'demoDate' => $demoDate->toDateString()]);
    }
}
