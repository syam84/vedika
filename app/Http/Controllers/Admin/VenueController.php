<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueImage;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Venue::class);

        $venues = Venue::query()->visibleTo($request->user())
            ->with('images')
            ->withCount(['halls', 'bookings as upcoming_count' => fn ($q) => $q->blocking()->where('start_at', '>=', now())])
            ->orderBy('name')->get();

        return view('admin.venues.index', compact('venues'));
    }

    public function create(): View
    {
        $this->authorize('create', Venue::class);

        return view('admin.venues.form', ['venue' => new Venue(['country' => 'India', 'status' => 'active'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Venue::class);

        $venue = new Venue($this->validated($request));
        $venue->organization_id = $request->user()->organization_id; // never from the form
        $venue->save();

        return redirect()->route('admin.venues.show', $venue)->with('status', 'Venue created. Add its halls next.');
    }

    public function show(Request $request, Venue $venue, DashboardService $dashboard): View
    {
        $this->authorize('view', $venue);

        $venue->load(['images', 'halls.images', 'packages', 'staff',
            'blockedDates' => fn ($q) => $q->where('ends_at', '>=', now())->orderBy('starts_at')->with('hall:id,name')]);

        $staffOptions = $request->user()->isOrgAdmin()
            ? User::query()->where('organization_id', $venue->organization_id)
                ->whereIn('role', [UserRole::VenueManager->value, UserRole::BookingStaff->value, UserRole::Receptionist->value])
                ->orderBy('name')->get()
            : collect();

        return view('admin.venues.show', [
            'venue' => $venue,
            'staffOptions' => $staffOptions,
        ] + $dashboard->build($request->user(), $venue->id));
    }

    public function edit(Venue $venue): View
    {
        $this->authorize('update', $venue);

        return view('admin.venues.form', compact('venue'));
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('update', $venue);

        $data = $this->validated($request, $venue);
        if (! $request->user()->can('administer', $venue)) {
            unset($data['status']); // managers cannot (de)activate
        }
        $venue->update($data);

        return redirect()->route('admin.venues.show', $venue)->with('status', 'Venue updated.');
    }

    public function toggle(Venue $venue): RedirectResponse
    {
        $this->authorize('administer', $venue);
        $venue->update(['status' => $venue->isActive() ? 'inactive' : 'active']);

        return back()->with('status', $venue->name.' is now '.$venue->status.'.');
    }

    public function uploadImages(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('update', $venue);
        $request->validate(['images' => ['required', 'array', 'max:10'], 'images.*' => ['image', 'max:5120']]);

        $order = (int) $venue->images()->max('sort_order');
        foreach ($request->file('images') as $file) {
            $venue->images()->create([
                'path' => $file->store("venues/{$venue->id}", 'public'),
                'sort_order' => ++$order,
            ]);
        }

        return back()->with('status', 'Images uploaded.');
    }

    public function destroyImage(Venue $venue, VenueImage $image): RedirectResponse
    {
        $this->authorize('update', $venue);
        abort_unless((int) $image->venue_id === (int) $venue->id, 404);

        if (! str_starts_with($image->path, 'http')) {
            Storage::disk('public')->delete($image->path);
        }
        $image->delete();

        return back()->with('status', 'Image removed.');
    }

    public function updateStaff(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('administer', $venue);

        $ids = $request->validate([
            'staff' => ['array'],
            'staff.*' => ['integer', Rule::exists('users', 'id')->where('organization_id', $venue->organization_id)],
        ])['staff'] ?? [];

        $venue->staff()->sync($ids);

        return back()->with('status', 'Venue team updated.');
    }

    private function validated(Request $request, ?Venue $venue = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'alpha_dash', 'max:150', Rule::unique('venues', 'slug')->ignore($venue?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'open' => ['required', 'date_format:H:i'],
            'close' => ['required', 'date_format:H:i'],
            'hold_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'advance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'online_requests' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $data['operating_hours'] = ['open' => $data['open'], 'close' => $data['close']];
        $data['settings'] = [
            'hold_hours' => (int) $data['hold_hours'],
            'advance_percent' => (int) $data['advance_percent'],
            'online_requests' => $request->boolean('online_requests'),
        ];
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        return collect($data)->except(['open', 'close', 'hold_hours', 'advance_percent', 'online_requests'])->all();
    }
}
