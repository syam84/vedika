@extends('layouts.admin')
@php $editing = $hall->exists; $sessions = collect($hall->sessions())->keyBy('key'); @endphp
@section('title', $editing ? 'Edit '.$hall->name : 'New hall')

@section('header')
    <div><p class="eyebrow">{{ $venue->name }}</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">{{ $editing ? 'Edit '.$hall->name : 'Add a hall' }}</h1></div>
@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('admin.halls.update', $hall) : route('admin.halls.store', $venue) }}" class="grid gap-6 xl:grid-cols-[1fr_340px]" x-data="{ pricing: @js(old('pricing_type', $hall->pricing_type?->value ?? 'session')) }">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="space-y-6">
        <section class="card p-6">
            <h2 class="font-bold text-ink">Hall</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <x-field name="name" label="Hall name" required :value="$hall->name"/>
                <x-select name="space_type" label="Classification" :options="\App\Enums\SpaceType::options()" :value="$hall->space_type"/>
                <x-textarea name="description" label="Description" rows="3" :value="$hall->description" wrap="md:col-span-2"/>
                <x-field name="max_capacity" type="number" label="Maximum capacity" required :value="$hall->max_capacity"/>
                <x-field name="min_guests" type="number" label="Minimum guests" :value="$hall->min_guests"/>
                <x-field name="facilities" label="Facilities" :value="implode(', ', $hall->facilityList())" hint="Comma separated — e.g. AC, Stage, Bridal room, Parking for 200" wrap="md:col-span-2"/>
            </div>
        </section>
        <section class="card p-6">
            <h2 class="font-bold text-ink">Sessions & timing</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                @foreach (['morning' => 'Morning', 'evening' => 'Evening', 'full_day' => 'Full day'] as $key => $label)
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <p class="text-sm font-bold text-ink">{{ $label }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <x-field name="sessions[{{ $key }}][start]" type="time" :value="$sessions[$key]['start'] ?? '08:00'"/>
                            <x-field name="sessions[{{ $key }}][end]" type="time" :value="$sessions[$key]['end'] ?? '22:00'"/>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-4">
                <x-field name="setup_minutes" type="number" label="Setup (min)" :value="$hall->setup_minutes"/>
                <x-field name="cleanup_minutes" type="number" label="Cleanup (min)" :value="$hall->cleanup_minutes"/>
                <x-field name="open" type="time" label="Opens" :value="data_get($hall->operating_hours, 'open', '07:00')"/>
                <x-field name="close" type="time" label="Closes" :value="data_get($hall->operating_hours, 'close', '23:30')"/>
            </div>
        </section>
    </div>
    <aside class="space-y-6">
        <section class="card space-y-4 p-6">
            <h2 class="font-bold text-ink">Pricing & rules</h2>
            <div>
                <label class="label">Pricing</label>
                <select name="pricing_type" x-model="pricing" class="input">@foreach (\App\Enums\PricingType::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            </div>
            <x-field name="base_price" type="number" step="0.01" label="Base price per session (₹)" required :value="$hall->base_price"/>
            <div x-show="pricing === 'hourly'" x-cloak><x-field name="hourly_rate" type="number" step="0.01" label="Hourly rate (₹)" :value="$hall->hourly_rate"/></div>
            <x-field name="full_day_multiplier" type="number" step="0.1" label="Full-day multiplier" :value="$hall->rule('full_day_multiplier', 1.7)"/>
            <x-field name="min_notice_days" type="number" label="Minimum notice (days)" :value="$hall->rule('min_notice_days', 1)"/>
            <x-select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$hall->status"/>
            <button class="btn btn-primary w-full">{{ $editing ? 'Save hall' : 'Create hall' }}</button>
            <a href="{{ route('admin.venues.show', $venue) }}" class="btn btn-ghost w-full">Cancel</a>
        </section>
    </aside>
</form>
@endsection
