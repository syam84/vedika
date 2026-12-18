@extends('layouts.admin')
@php $editing = $venue->exists; @endphp
@section('title', $editing ? 'Edit '.$venue->name : 'New venue')

@section('header')
    <div><p class="eyebrow">Venues</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">{{ $editing ? 'Edit '.$venue->name : 'Add a venue' }}</h1></div>
@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('admin.venues.update', $venue) : route('admin.venues.store') }}" class="grid gap-6 xl:grid-cols-[1fr_340px]">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="space-y-6">
        <section class="card p-6">
            <h2 class="font-bold text-ink">Venue</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <x-field name="name" label="Venue name" required :value="$venue->name"/>
                <x-field name="slug" label="URL slug" :value="$venue->slug" hint="/venues/your-slug — leave blank to generate"/>
                <x-textarea name="description" label="Description" rows="4" :value="$venue->description" wrap="md:col-span-2"/>
            </div>
        </section>
        <section class="card p-6">
            <h2 class="font-bold text-ink">Location</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                <x-field name="address" label="Address" :value="$venue->address" wrap="md:col-span-3"/>
                <x-field name="city" label="City" required :value="$venue->city"/>
                <x-field name="state" label="State" :value="$venue->state ?? 'Kerala'"/>
                <x-field name="postal_code" label="Postal code" :value="$venue->postal_code"/>
                <x-field name="country" label="Country" :value="$venue->country"/>
                <x-field name="latitude" label="Latitude" :value="$venue->latitude"/>
                <x-field name="longitude" label="Longitude" :value="$venue->longitude"/>
            </div>
        </section>
        <section class="card p-6">
            <h2 class="font-bold text-ink">Contact</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                <x-field name="contact_person" label="Contact person" :value="$venue->contact_person"/>
                <x-field name="contact_phone" label="Phone" :value="$venue->contact_phone"/>
                <x-field name="contact_email" type="email" label="Email" :value="$venue->contact_email"/>
            </div>
        </section>
    </div>
    <aside class="space-y-6">
        <section class="card space-y-4 p-6">
            <h2 class="font-bold text-ink">Venue settings</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-field name="open" type="time" label="Opens" :value="data_get($venue->operating_hours, 'open', '08:00')"/>
                <x-field name="close" type="time" label="Closes" :value="data_get($venue->operating_hours, 'close', '23:00')"/>
            </div>
            <x-field name="hold_hours" type="number" label="Tentative hold (hours)" :value="$venue->setting('hold_hours', 48)"/>
            <x-field name="advance_percent" type="number" label="Advance to confirm (%)" :value="$venue->setting('advance_percent', 30)"/>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="online_requests" value="0"><input type="checkbox" name="online_requests" value="1" @checked(old('online_requests', $venue->setting('online_requests', true))) class="rounded border-slate-300 text-brand-600"> Accept online booking requests</label>
            @if (! $editing || auth()->user()->can('administer', $venue))
                <x-select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$venue->status"/>
            @endif
            <button class="btn btn-primary w-full">{{ $editing ? 'Save venue' : 'Create venue' }}</button>
        </section>
    </aside>
</form>
@endsection
