@extends('layouts.admin')
@section('title', 'Register enquiry')

@section('header')
    <div><p class="eyebrow">Enquiries</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Register an enquiry</h1></div>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.enquiries.store') }}" class="card max-w-3xl p-6" x-data="{ venue: @js((string) old('venue_id', $enquiry->venue_id ?? ($venues->count() === 1 ? $venues->first()->id : ''))), halls: @js($halls) }">
    @csrf
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label">Venue <span class="text-rose-500">*</span></label>
            <select name="venue_id" class="input" x-model="venue" required>
                <option value="">Select venue</option>
                @foreach ($venues as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label">Hall</label>
            <select name="hall_id" class="input"><option value="">Any hall</option>
                <template x-for="h in halls.filter(h => String(h.venue_id) === venue)" :key="h.id"><option :value="h.id" x-text="h.name"></option></template>
            </select>
        </div>
        <x-field name="name" label="Customer name" required/>
        <x-field name="phone" label="Phone" required/>
        <x-field name="email" type="email" label="Email"/>
        <x-select name="event_type_id" label="Occasion" :options="$eventTypes" placeholder="Select"/>
        <x-field name="event_date" type="date" label="Preferred date"/>
        <x-field name="guests" type="number" label="Guests"/>
        <x-select name="source" label="Source" :options="['phone' => 'Phone call', 'walk_in' => 'Walk-in', 'referral' => 'Referral', 'website' => 'Website']" :value="$enquiry->source"/>
        <x-field name="follow_up_at" type="datetime-local" label="Follow up"/>
        <x-textarea name="message" label="Notes" wrap="md:col-span-2" placeholder="Budget, preferred muhurtham, food preference…"/>
    </div>
    <div class="mt-6 flex justify-end gap-2"><a href="{{ route('admin.enquiries.index') }}" class="btn btn-ghost">Cancel</a><button class="btn btn-primary">Save enquiry</button></div>
</form>
@endsection
