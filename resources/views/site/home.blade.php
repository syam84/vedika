@extends('layouts.site')
@section('title', 'Find your wedding venue')

@section('content')
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -left-32 -top-40 h-[520px] w-[520px] rounded-full bg-brand-100/70 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 top-10 h-[420px] w-[420px] rounded-full bg-accent-100/80 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl px-4 pb-16 pt-14 sm:px-6 md:pt-20">
        <div class="max-w-3xl">
            <span class="chip bg-white text-brand-700 ring-brand-100"><x-icon name="sparkles" class="h-3.5 w-3.5 text-accent-500"/>Live availability across {{ $featured->count() }} venues</span>
            <h1 class="mt-5 font-display text-[42px] font-medium leading-[1.05] tracking-tight text-ink sm:text-6xl">
                The right hall for your<br class="hidden sm:block"> <span class="relative inline-block">big day<svg class="absolute -bottom-2 left-0 h-3 w-full" viewBox="0 0 200 12" preserveAspectRatio="none"><path d="M2 9 Q100 1 198 8" stroke="#ffd23f" stroke-width="5" fill="none" stroke-linecap="round"/></svg></span>, without the phone calls.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-500">Compare wedding halls, lawns and resorts by capacity and price, see which sessions are free on your date, and send a booking request directly to the venue.</p>
        </div>

        @include('partials.search-form', ['class' => 'mt-10 max-w-5xl', 'filters' => []])

        <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
            <span class="text-slate-400">Popular:</span>
            @foreach ($cities as $city)
                <a href="{{ route('venues.index', ['location' => $city]) }}" class="whitespace-nowrap rounded-full border border-slate-200 bg-white px-3 py-1 font-semibold text-slate-600 hover:border-brand-200 hover:text-brand-700">{{ $city }}</a>
            @endforeach
            <a href="{{ route('venues.index', ['location' => 'Kozhikode', 'guests' => 500, 'type' => 'indoor', 'date' => $demoDate]) }}"
               class="whitespace-nowrap rounded-full bg-accent-100 px-3 py-1 font-semibold text-accent-800 hover:bg-accent-200">Try: Kozhikode · 15 Feb · 500 guests · Indoor</a>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 sm:px-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Featured venues</p>
            <h2 class="mt-2 font-display text-3xl font-medium text-ink">Celebrate across Kerala</h2>
        </div>
        <a href="{{ route('venues.index') }}" class="hidden items-center gap-1.5 whitespace-nowrap text-sm font-bold text-brand-700 sm:inline-flex">View all <x-icon name="arrow" class="h-4 w-4"/></a>
    </div>
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($featured as $venue)
            @include('partials.venue-card', ['venue' => $venue])
        @empty
            <p class="text-slate-400">No venues yet — run <code>php artisan db:seed</code>.</p>
        @endforelse
    </div>
</section>

<section id="how" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
    <div class="card overflow-hidden">
        <div class="grid md:grid-cols-3">
            @foreach ([
                ['search', 'Search by date & guests', 'Filter halls by location, guest count and indoor or outdoor — only halls that fit are shown.'],
                ['calendar', 'See real availability', 'Morning, evening or full-day sessions are checked live against each hall’s own calendar.'],
                ['check', 'Request & confirm', 'Send a request in a minute. The venue team confirms, collects the advance and plans the day.'],
            ] as $i => [$icon, $title, $text])
                <div class="relative p-8 {{ $i ? 'md:border-l border-t md:border-t-0 border-slate-100' : '' }}">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl {{ $i === 1 ? 'bg-accent-100 text-accent-700' : 'bg-brand-50 text-brand-600' }}"><x-icon :name="$icon"/></span>
                    <p class="mt-5 text-xs font-bold text-slate-400">STEP {{ $i + 1 }}</p>
                    <h3 class="mt-1 font-display text-xl font-semibold text-ink">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="owners" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
    <div class="relative overflow-hidden rounded-[28px] bg-ink px-8 py-12 text-white md:px-14 md:py-16">
        <div class="pointer-events-none absolute -right-20 -top-24 h-80 w-80 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 right-40 h-72 w-72 rounded-full bg-accent-400/20 blur-3xl"></div>
        <div class="relative grid items-center gap-10 md:grid-cols-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-accent-300">For venue groups</p>
                <h2 class="mt-3 font-display text-3xl font-medium leading-tight md:text-4xl">Run every venue and hall from one calendar.</h2>
                <p class="mt-4 max-w-md text-brand-100/80">Bookings, enquiries, payments and client follow-ups — with each manager seeing only the venues they run.</p>
                <a href="{{ route('login') }}" class="btn btn-accent mt-7">Open the admin demo <x-icon name="arrow" class="h-4 w-4"/></a>
            </div>
            <ul class="grid gap-3 text-sm sm:grid-cols-2">
                @foreach (['Multi-venue dashboard', 'Hall-level conflict checks', 'Setup & cleanup buffers', 'Venue-based staff access', 'Payments & balances', 'Client communication log'] as $item)
                    <li class="flex items-center gap-3 rounded-2xl bg-white/5 px-4 py-3 ring-1 ring-white/10"><x-icon name="check" class="h-4 w-4 text-accent-300"/>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endsection
