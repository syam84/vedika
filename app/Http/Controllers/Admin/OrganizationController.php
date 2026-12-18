<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function edit(Request $request): View
    {
        $organization = $request->user()->organization;
        $this->authorize('update', $organization);

        return view('admin.organization.edit', [
            'organization' => $organization,
            'eventTypes' => EventType::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $request->user()->organization;
        $this->authorize('update', $organization);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url', 'max:200'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store("organizations/{$organization->id}", 'public');
        }
        $data['settings'] = array_merge((array) $organization->settings, ['tax_rate' => (float) $data['tax_rate']]);
        $organization->update(collect($data)->except(['tax_rate', 'logo'])->all());

        return back()->with('status', 'Organization settings saved.');
    }

    public function storeEventType(Request $request): RedirectResponse
    {
        $this->authorize('update', $request->user()->organization);
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);

        EventType::query()->firstOrCreate(
            ['organization_id' => $request->user()->organization_id, 'slug' => \Illuminate\Support\Str::slug($data['name'])],
            ['name' => $data['name'], 'is_active' => true]
        );

        return back()->with('status', 'Event type added.');
    }

    public function toggleEventType(Request $request, EventType $eventType): RedirectResponse
    {
        $this->authorize('update', $request->user()->organization);
        $eventType->update(['is_active' => ! $eventType->is_active]);

        return back();
    }
}
