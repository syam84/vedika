<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PricingType;
use App\Enums\SpaceType;
use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HallController extends Controller
{
    public function create(Venue $venue): View
    {
        $this->authorize('create', [Hall::class, $venue]);

        return view('admin.halls.form', ['venue' => $venue, 'hall' => new Hall([
            'space_type' => SpaceType::Indoor, 'pricing_type' => PricingType::Session,
            'setup_minutes' => 60, 'cleanup_minutes' => 60, 'status' => 'active',
        ])]);
    }

    public function store(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('create', [Hall::class, $venue]);

        $hall = new Hall($this->validated($request, $venue));
        $hall->organization_id = $venue->organization_id;
        $hall->venue_id = $venue->id;
        $hall->save();

        return redirect()->route('admin.venues.show', $venue)->with('status', "{$hall->name} added.");
    }

    public function edit(Hall $hall): View
    {
        $this->authorize('update', $hall);

        return view('admin.halls.form', ['venue' => $hall->venue, 'hall' => $hall]);
    }

    public function update(Request $request, Hall $hall): RedirectResponse
    {
        $this->authorize('update', $hall);
        $hall->update($this->validated($request, $hall->venue, $hall));

        return redirect()->route('admin.venues.show', $hall->venue_id)->with('status', "{$hall->name} updated.");
    }

    private function validated(Request $request, Venue $venue, ?Hall $hall = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'max_capacity' => ['required', 'integer', 'min:1', 'max:20000'],
            'min_guests' => ['nullable', 'integer', 'min:0', 'lte:max_capacity'],
            'space_type' => ['required', Rule::enum(SpaceType::class)],
            'pricing_type' => ['required', Rule::enum(PricingType::class)],
            'base_price' => ['required', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'required_if:pricing_type,hourly'],
            'facilities' => ['nullable', 'string', 'max:1000'],
            'setup_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'cleanup_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'open' => ['required', 'date_format:H:i'],
            'close' => ['required', 'date_format:H:i'],
            'sessions' => ['required', 'array'],
            'sessions.*.start' => ['required', 'date_format:H:i'],
            'sessions.*.end' => ['required', 'date_format:H:i'],
            'full_day_multiplier' => ['required', 'numeric', 'min:1', 'max:5'],
            'min_notice_days' => ['required', 'integer', 'min:0', 'max:365'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $labels = ['morning' => 'Morning', 'evening' => 'Evening', 'full_day' => 'Full day'];
        $sessions = collect($labels)->map(fn ($label, $key) => [
            'key' => $key, 'label' => $label,
            'start' => $data['sessions'][$key]['start'] ?? '08:00',
            'end' => $data['sessions'][$key]['end'] ?? '22:00',
        ])->values()->all();

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'max_capacity' => $data['max_capacity'],
            'min_guests' => $data['min_guests'] ?? 0,
            'space_type' => $data['space_type'],
            'pricing_type' => $data['pricing_type'],
            'base_price' => $data['base_price'],
            'hourly_rate' => $data['hourly_rate'] ?? null,
            'facilities' => collect(explode(',', (string) ($data['facilities'] ?? '')))->map(fn ($f) => trim($f))->filter()->values()->all(),
            'setup_minutes' => $data['setup_minutes'],
            'cleanup_minutes' => $data['cleanup_minutes'],
            'operating_hours' => ['open' => $data['open'], 'close' => $data['close']],
            'booking_rules' => [
                'sessions' => $sessions,
                'full_day_multiplier' => (float) $data['full_day_multiplier'],
                'min_notice_days' => (int) $data['min_notice_days'],
            ],
            'status' => $data['status'],
        ];
    }
}
