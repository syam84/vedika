@extends('layouts.admin')
@php $editing = $booking->exists; @endphp
@section('title', $editing ? 'Edit '.$booking->reference : 'New booking')

@section('header')
    <div>
        <p class="eyebrow">{{ $editing ? $booking->reference : ($enquiry ? 'Convert enquiry' : 'Bookings') }}</p>
        <h1 class="mt-1 font-display text-3xl font-medium text-ink">{{ $editing ? 'Edit booking' : 'New booking' }}</h1>
    </div>
@endsection

@section('content')
@php
    $initial = [
        'venueId' => (string) old('venue_id', $booking->venue_id ?? ($venues->count() === 1 ? $venues->first()->id : '')),
        'hallId' => (string) old('hall_id', $booking->hall_id),
        'date' => old('event_date', $booking->event_date ? \Carbon\Carbon::parse($booking->event_date)->toDateString() : ''),
        'session' => old('session', $booking->session ?? ''),
        'start' => old('start_time', $booking->exists && $booking->session === 'custom' ? $booking->start_at->format('H:i') : '10:00'),
        'end' => old('end_time', $booking->exists && $booking->session === 'custom' ? $booking->end_at->format('H:i') : '14:00'),
        'guests' => old('guests', $booking->guests),
        'packageId' => (string) old('package_id', $booking->package_id),
        'ignore' => $booking->id,
    ];
@endphp
<form method="POST" action="{{ $editing ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}"
      x-data="bookingForm(@js($initial), @js($halls), @js($packages))" x-init="init()" class="grid gap-6 xl:grid-cols-[1fr_360px]">
    @csrf
    @if ($editing) @method('PUT') @endif
    @if ($enquiry)<input type="hidden" name="enquiry_id" value="{{ $enquiry->id }}">@endif

    <div class="space-y-6">
        <section class="card p-6">
            <h2 class="font-bold text-ink">Venue, hall & slot</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="label">Venue <span class="text-rose-500">*</span></label>
                    <select class="input" x-model="venueId" @change="hallId=''; packageId=''; check()" @disabled($editing) required>
                        <option value="">Select venue</option>
                        @foreach ($venues as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                    </select>
                    @if ($editing)<p class="mt-1 text-xs text-slate-400">A booking stays within its venue.</p>@endif
                </div>
                <div>
                    <label class="label">Hall <span class="text-rose-500">*</span></label>
                    <select name="hall_id" class="input" x-model="hallId" @change="check()" required>
                        <option value="">Select hall</option>
                        <template x-for="h in venueHalls" :key="h.id"><option :value="h.id" x-text="`${h.name} · ${h.min}–${h.capacity} · ${h.type}`" :selected="String(h.id) === hallId"></option></template>
                    </select>
                    @error('hall_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Event date <span class="text-rose-500">*</span></label>
                    <input type="date" name="event_date" class="input" x-model="date" @change="check()" required>
                    @error('event_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Guests <span class="text-rose-500">*</span></label>
                    <input type="number" name="guests" min="1" class="input" x-model="guests" @change="check()" required>
                    <p class="mt-1 text-xs" :class="guestWarning ? 'text-accent-700 font-semibold' : 'text-slate-400'" x-text="guestWarning || (hall ? `Capacity ${hall.min}–${hall.capacity}` : '')"></p>
                </div>
            </div>

            <div class="mt-5">
                <p class="label">Session <span class="text-rose-500">*</span></p>
                <p x-show="!hallId || !date" class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Choose a hall and date to see availability.</p>
                <div class="grid gap-2 sm:grid-cols-4" x-show="hallId && date" x-cloak>
                    <template x-for="s in sessions" :key="s.key">
                        <label class="cursor-pointer rounded-xl border px-3 py-2.5 text-sm transition"
                               :class="session === s.key ? 'border-brand-500 bg-brand-50 ring-4 ring-brand-100' : (s.status === 'free' || s.key === sessionOriginal ? 'border-slate-200 hover:border-brand-300' : 'border-slate-100 bg-slate-50')">
                            <input type="radio" name="session" class="sr-only" :value="s.key" x-model="session" @change="check()">
                            <span class="block font-bold text-ink" x-text="s.label"></span>
                            <span class="block text-xs text-slate-500" x-text="s.time"></span>
                            <span class="mt-1 inline-block text-[11px] font-bold uppercase tracking-wide"
                                  :class="{ 'text-emerald-600': s.status==='free', 'text-accent-700': s.status==='pending', 'text-rose-500': s.status==='booked' || s.status==='blocked', 'text-slate-400': s.status==='past' }"
                                  x-text="({free:'Free', pending:'Requested', booked:'Booked', blocked:'Blocked', past:'Past'})[s.status]"></span>
                        </label>
                    </template>
                    <label class="cursor-pointer rounded-xl border px-3 py-2.5 text-sm" :class="session === 'custom' ? 'border-brand-500 bg-brand-50 ring-4 ring-brand-100' : 'border-slate-200'">
                        <input type="radio" name="session" class="sr-only" value="custom" x-model="session" @change="check()">
                        <span class="block font-bold text-ink">Custom</span><span class="block text-xs text-slate-500">Set times</span>
                    </label>
                </div>
                <div class="mt-3 grid max-w-sm grid-cols-2 gap-3" x-show="session === 'custom'" x-cloak>
                    <div><label class="label">Start</label><input type="time" name="start_time" class="input" x-model="start" @change="check()"></div>
                    <div><label class="label">End</label><input type="time" name="end_time" class="input" x-model="end" @change="check()"></div>
                </div>
                @error('session')<p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                <p x-show="conflict" x-cloak class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700" x-text="conflict"></p>
                <p x-show="hall && !conflict && session" x-cloak class="mt-3 text-xs text-slate-400" x-text="hall ? `Includes ${hall.setup} min setup and ${hall.cleanup} min cleanup buffer around the event.` : ''"></p>
            </div>
        </section>

        <section class="card p-6">
            <h2 class="font-bold text-ink">Event details</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <x-select name="event_type_id" label="Occasion" :options="$eventTypes" :value="$booking->event_type_id" placeholder="Select"/>
                <div>
                    <label class="label">Package</label>
                    <select name="package_id" class="input" x-model="packageId" @change="check()">
                        <option value="">Hall only</option>
                        <template x-for="p in venuePackages" :key="p.id"><option :value="p.id" x-text="`${p.name} — ${p.price}`" :selected="String(p.id) === packageId"></option></template>
                    </select>
                </div>
                @if ($canDiscount)
                    <x-field name="discount" type="number" step="0.01" min="0" label="Discount (₹)" :value="$booking->discount ?? 0"/>
                @endif
                @unless ($editing)
                    <x-select name="source" label="Source" :options="['phone' => 'Phone', 'walk_in' => 'Walk-in', 'admin' => 'Staff', 'website' => 'Website']" value="phone"/>
                @endunless
                <x-textarea name="customer_notes" label="Customer requirements" :value="$booking->customer_notes" wrap="md:col-span-2"/>
                <x-textarea name="internal_notes" label="Internal notes" :value="$booking->internal_notes" rows="2" wrap="md:col-span-2"/>
            </div>
        </section>
    </div>

    <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        @unless ($editing)
            <section class="card p-6">
                <h2 class="font-bold text-ink">Customer</h2>
                <div class="mt-4 space-y-3.5">
                    <x-field name="customer_name" label="Name" required :value="$enquiry?->name"/>
                    <x-field name="customer_phone" label="Phone" required :value="$enquiry?->phone"/>
                    <x-field name="customer_email" type="email" label="Email" :value="$enquiry?->email"/>
                    <p class="text-xs text-slate-400">Matched to an existing customer by email or phone.</p>
                </div>
            </section>
        @else
            <section class="card p-6">
                <h2 class="font-bold text-ink">Customer</h2>
                <p class="mt-2 font-semibold text-ink">{{ $booking->customer->name }}</p>
                <p class="text-sm text-slate-500">{{ $booking->customer->phone }} · {{ $booking->customer->email }}</p>
            </section>
        @endunless

        <section class="card overflow-hidden">
            <div class="bg-gradient-to-br from-brand-50 to-accent-50 px-6 py-4"><h2 class="font-bold text-ink">Estimate</h2></div>
            <dl class="space-y-2 px-6 py-4 text-sm" x-show="quote" x-cloak>
                <div class="flex justify-between"><dt>Hall</dt><dd class="font-semibold text-ink" x-text="inr(quote?.hall_amount)"></dd></div>
                <div class="flex justify-between"><dt>Package</dt><dd class="font-semibold text-ink" x-text="inr(quote?.package_amount)"></dd></div>
                <div class="flex justify-between"><dt>Tax (<span x-text="quote?.tax_rate"></span>%)</dt><dd class="font-semibold text-ink" x-text="inr(quote?.tax_amount)"></dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-2 text-base"><dt class="font-bold text-ink">Total</dt><dd class="font-bold text-brand-700" x-text="inr(quote?.total)"></dd></div>
                <p class="text-xs text-slate-400">Before discount. Final amount is calculated on save.</p>
            </dl>
            <p class="px-6 py-4 text-sm text-slate-400" x-show="!quote">Pick a hall, date and session.</p>

            <div class="space-y-3 border-t border-slate-100 px-6 py-5">
                @unless ($editing)
                    @if (auth()->user()->isReceptionist())
                        <input type="hidden" name="status" value="tentative">
                        <p class="rounded-xl bg-accent-50 px-3 py-2 text-xs text-accent-800">Receptionists place a tentative hold. A manager or booking staff confirms it.</p>
                    @else
                        <x-select name="status" label="Save as" :options="['confirmed' => 'Confirmed', 'tentative' => 'Tentative hold']" :value="$booking->status"/>
                    @endif
                @endunless
                <button class="btn btn-primary w-full" :disabled="!!conflict">{{ $editing ? 'Save changes' : 'Create booking' }}</button>
                <a href="{{ $editing ? route('admin.bookings.show', $booking) : route('admin.bookings.index') }}" class="btn btn-ghost w-full">Cancel</a>
            </div>
        </section>
    </aside>
</form>
@endsection

@push('scripts')
<script>
    function bookingForm(initial, halls, packages) {
        return {
            ...initial, sessionOriginal: initial.session, sessions: [], quote: null, conflict: null, timer: null,
            get venueHalls() { return halls.filter(h => String(h.venue_id) === String(this.venueId)); },
            get venuePackages() { return packages.filter(p => String(p.venue_id) === String(this.venueId)); },
            get hall() { return halls.find(h => String(h.id) === String(this.hallId)) || null; },
            get guestWarning() {
                if (!this.hall || !this.guests) return '';
                if (+this.guests > this.hall.capacity) return `Over capacity (${this.hall.capacity} max)`;
                if (+this.guests < this.hall.min) return `Below minimum of ${this.hall.min}`;
                return '';
            },
            init() { if (!this.venueId && this.hallId) { const h = this.hall; if (h) this.venueId = String(h.venue_id); } this.check(); },
            inr(v) { return v == null ? '—' : '₹' + Math.round(v).toLocaleString('en-IN'); },
            check() {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.fetch(), 150);
            },
            async fetch() {
                if (!this.hallId || !this.date) { this.sessions = []; this.quote = null; this.conflict = null; return; }
                const p = new URLSearchParams({ hall_id: this.hallId, date: this.date });
                if (this.guests) p.set('guests', this.guests);
                if (this.packageId) p.set('package_id', this.packageId);
                if (this.ignore) p.set('ignore', this.ignore);
                if (this.session) { p.set('session', this.session); if (this.session === 'custom') { p.set('start_time', this.start); p.set('end_time', this.end); } }
                const res = await fetch(@js(route('admin.bookings.availability')) + '?' + p, { headers: { Accept: 'application/json' } });
                if (!res.ok) { this.conflict = 'Could not check availability.'; return; }
                const json = await res.json();
                this.sessions = json.sessions; this.quote = json.quote; this.conflict = json.conflict;
            },
        };
    }
</script>
@endpush
