@extends('layouts.site')
@section('title', $hall->name.' · '.$venue->name)

@section('content')
<section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
    <nav class="text-sm text-slate-400">
        <a href="{{ route('venues.index') }}" class="hover:text-brand-700">Venues</a> <span class="mx-1">/</span>
        <a href="{{ route('venues.show', $venue) }}" class="hover:text-brand-700">{{ $venue->name }}</a> <span class="mx-1">/</span>
        <span class="text-slate-600">{{ $hall->name }}</span>
    </nav>
</section>

<section class="mx-auto mt-5 grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_420px]">
    <div>
        <x-cover :image="$hall->coverUrl()" :seed="$hall->id + 2" :title="$hall->name" class="aspect-[16/9] rounded-3xl">
            <div class="absolute bottom-4 left-4 flex gap-2">
                <span class="chip bg-white/95 px-3 py-1 text-ink ring-white">{{ $hall->space_type->label() }}</span>
                <span class="chip bg-white/95 px-3 py-1 text-ink ring-white">{{ $venue->city }}</span>
            </div>
        </x-cover>

        {{-- Customers always see exactly which venue + hall they are booking --}}
        <p class="mt-7 text-sm font-semibold text-brand-700"><a href="{{ route('venues.show', $venue) }}">{{ $venue->name }}</a> · {{ $venue->location() }}</p>
        <h1 class="mt-1 font-display text-4xl font-medium tracking-tight text-ink">{{ $hall->name }}</h1>
        <p class="mt-4 max-w-3xl leading-relaxed text-slate-600">{{ $hall->description }}</p>

        <dl class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['users', 'Capacity', \App\Support\Format::number($hall->max_capacity).' guests'],
                ['customer', 'Minimum', \App\Support\Format::number($hall->min_guests).' guests'],
                ['rupee', 'Price', $hall->priceLabel()],
                ['clock', 'Buffers', $hall->setup_minutes.'m / '.$hall->cleanup_minutes.'m'],
            ] as [$icon, $label, $value])
                <div class="card p-4">
                    <x-icon :name="$icon" class="h-5 w-5 text-brand-500"/>
                    <dt class="mt-3 text-xs font-semibold text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5 text-sm font-bold text-ink">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <h2 class="mt-10 font-display text-xl font-semibold text-ink">Facilities</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($hall->facilityList() as $facility)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm"><x-icon name="check" class="h-4 w-4 text-emerald-500"/>{{ $facility }}</span>
            @endforeach
        </div>

        <h2 class="mt-10 font-display text-xl font-semibold text-ink">Sessions</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach ($hall->sessions() as $s)
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="font-bold text-ink">{{ $s['label'] }}</p>
                    <p class="text-sm text-slate-500">{{ date('g:i A', strtotime($s['start'])) }} – {{ date('g:i A', strtotime($s['end'])) }}</p>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-slate-400">Setup ({{ $hall->setup_minutes }} min) and cleanup ({{ $hall->cleanup_minutes }} min) time is reserved around every event.</p>

        @if ($otherHalls->isNotEmpty())
            <h2 class="mt-12 font-display text-xl font-semibold text-ink">Other halls at {{ $venue->name }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ($otherHalls as $other)
                    <a href="{{ route('halls.show', [$venue, $other] + array_filter(['date' => $date, 'guests' => $guests])) }}" class="group card overflow-hidden">
                        <x-cover :image="$other->coverUrl()" :seed="$other->id + 2" :title="$other->name" class="aspect-[16/10]"/>
                        <div class="p-4"><p class="font-bold text-ink group-hover:text-brand-700">{{ $other->name }}</p><p class="text-xs text-slate-500">{{ $other->capacityLabel() }}</p></div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Availability + booking request --}}
    <aside class="lg:sticky lg:top-24 lg:self-start">
        <div class="card overflow-hidden" x-data="hallBooking({ url: @js(route('halls.availability', [$venue, $hall])), date: @js(old('date', $date)), session: @js(old('session')) })">
            <div class="bg-gradient-to-br from-brand-50 to-accent-50 px-6 py-5">
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Check availability</p>
                <p class="mt-1 font-display text-2xl font-semibold text-ink">{{ $hall->priceLabel() }}</p>
            </div>
            <form method="POST" action="{{ route('halls.request', [$venue, $hall]) }}" class="space-y-4 p-6">
                @csrf
                <div>
                    <label class="label" for="date">Event date <span class="text-rose-500">*</span></label>
                    <input id="date" type="date" name="date" x-model="date" @change="load()" min="{{ now()->addDays($hall->minNoticeDays())->toDateString() }}" required class="input">
                    @error('date')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <p class="label">Session <span class="text-rose-500">*</span></p>
                    <p x-show="!date" class="rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500">Pick a date to see free sessions.</p>
                    <p x-show="loading" x-cloak class="px-1 py-3 text-sm text-slate-500">Checking the calendar…</p>
                    <p x-show="error" x-cloak x-text="error" class="text-sm text-rose-600"></p>
                    <div class="grid gap-2" x-show="date && !loading" x-cloak>
                        <template x-for="s in sessions" :key="s.key">
                            <button type="button" @click="pick(s)" :disabled="!s.available"
                                class="flex items-center justify-between rounded-xl border px-4 py-3 text-left text-sm transition"
                                :class="session === s.key ? 'border-brand-500 bg-brand-50 ring-4 ring-brand-100' : (s.available ? 'border-slate-200 hover:border-brand-300' : 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-70')">
                                <span><span class="block font-bold text-ink" x-text="s.label"></span><span class="text-xs text-slate-500" x-text="s.time"></span></span>
                                <span class="chip" :class="{
                                    'bg-emerald-50 text-emerald-700 ring-emerald-200': s.status === 'free',
                                    'bg-accent-50 text-accent-800 ring-accent-200': s.status === 'pending',
                                    'bg-slate-100 text-slate-500 ring-slate-200': ['booked','blocked','past'].includes(s.status)
                                }" x-text="({free:'Available', pending:'Requested by others', booked:'Booked', blocked:'Unavailable', past:'Past'})[s.status]"></span>
                            </button>
                        </template>
                    </div>
                    <input type="hidden" name="session" :value="session">
                    @error('session')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-field name="guests" type="number" label="Guests" required :value="$guests" min="{{ $hall->min_guests }}" max="{{ $hall->max_capacity }}" :hint="$hall->min_guests.'–'.$hall->max_capacity"/>
                    <x-select name="event_type_id" label="Occasion" :options="$eventTypes->pluck('name', 'id')" placeholder="Select"/>
                </div>
                @if ($venue->packages->isNotEmpty())
                    <x-select name="package_id" label="Package (optional)" :options="$venue->packages->mapWithKeys(fn ($p) => [$p->id => $p->name.' — '.$p->priceLabel()])" placeholder="Hall only"/>
                @endif
                <x-field name="name" label="Your name" required :value="auth()->user()?->name"/>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="phone" label="Phone" required placeholder="+91 98…" :value="auth()->user()?->phone"/>
                    <x-field name="email" type="email" label="Email" required :value="auth()->user()?->email"/>
                </div>
                <x-textarea name="notes" label="Notes" rows="2" placeholder="Muhurtham time, decor ideas…"/>

                <button class="btn btn-accent w-full py-3 text-[15px]" :disabled="!session">Request this booking</button>
                <p class="text-center text-xs text-slate-400">No payment now. {{ $venue->name }} confirms your request and shares the advance details.</p>
            </form>
        </div>
    </aside>
</section>
@endsection

@push('scripts')
<script>
    function hallBooking(cfg) {
        return {
            date: cfg.date || '', session: cfg.session || '', sessions: [], loading: false, error: null,
            init() { if (this.date) this.load(); },
            async load() {
                if (!this.date) { this.sessions = []; return; }
                this.loading = true; this.error = null;
                try {
                    const res = await fetch(cfg.url + '?date=' + encodeURIComponent(this.date), { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Could not check availability.');
                    this.sessions = json.sessions;
                    if (!this.sessions.some(s => s.key === this.session && s.available)) this.session = '';
                } catch (e) { this.error = e.message; this.sessions = []; }
                finally { this.loading = false; }
            },
            pick(s) { if (s.available) this.session = s.key; },
        };
    }
</script>
@endpush
