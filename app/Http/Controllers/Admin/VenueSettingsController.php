<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\Package;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Packages and blocked dates — venue-specific settings. */
class VenueSettingsController extends Controller
{
    public function storePackage(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('update', $venue);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_type' => ['required', Rule::in(['per_guest', 'flat'])],
            'inclusions' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['inclusions'] = collect(explode(',', (string) ($data['inclusions'] ?? '')))->map(fn ($i) => trim($i))->filter()->values()->all();

        $package = new Package($data + ['is_active' => true]);
        $package->organization_id = $venue->organization_id;
        $package->venue_id = $venue->id;
        $package->save();

        return back()->with('status', 'Package added.');
    }

    public function destroyPackage(Package $package): RedirectResponse
    {
        $this->authorize('update', $package->venue);
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('status', $package->name.($package->is_active ? ' enabled.' : ' disabled.'));
    }

    public function storeBlockedDate(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('update', $venue);
        $data = $request->validate([
            'hall_id' => ['nullable', Rule::exists('halls', 'id')->where('venue_id', $venue->id)],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $block = new BlockedDate([
            'hall_id' => $data['hall_id'] ?? null,
            'starts_at' => Carbon::parse($data['from'])->startOfDay(),
            'ends_at' => Carbon::parse($data['to'])->endOfDay(),
            'reason' => $data['reason'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        $block->organization_id = $venue->organization_id;
        $block->venue_id = $venue->id;
        $block->save();

        return back()->with('status', 'Dates blocked.');
    }

    public function destroyBlockedDate(BlockedDate $blockedDate): RedirectResponse
    {
        $this->authorize('update', $blockedDate->venue);
        $blockedDate->delete();

        return back()->with('status', 'Block removed.');
    }
}
