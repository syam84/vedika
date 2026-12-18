@extends('layouts.site')
@section('title', $venue->name)

@section('content')
<section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
    <nav class="text-sm text-slate-400"><a href="{{ route('venues.index') }}" class="hover:text-brand-700">Venues</a> <span class="mx-1">/</span> <a href="{{ route('venues.index', ['location' => $venue->city]) }}" class="hover:text-brand-700">{{ $venue->city }}</a> <span class="mx-1">/</span> <span class="text-slate-600">{{ $venue->name }}</span></nav>

    {{-- Venue-specific gallery --}}
    @php $imgs = $venue->images; @endphp
    <div class="mt-5 grid gap-3 md:h-[420px] md:grid-cols-4 md:grid-rows-2">
        <x-cover :image="$imgs->get(0)?->url()" :seed="$venue->id" :title="$venue->name" class="aspect-[16/10] rounded-3xl md:col-span-2 md:row-span-2 md:aspect-auto"/>
        @foreach (range(1, 4) as $i)
            <x-cover :image="$imgs->get($i)?->url()" :seed="$venue->id + $i" :title="$venue->name" class="hidden rounded-3xl md:block"/>
        @endforeach
    </div>
</section>

<section class="mx-auto mt-10 grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_380px]">
    <div>
        <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-brand-600"><x-icon name="pin" class="h-3.5 w-3.5"/>{{ $venue->address }}, {{ $venue->location() }}</p>
        <h1 class="mt-2 font-display text-4xl font-medium tracking-tight text-ink">{{ $venue->name }}</h1>
        <p class="mt-4 max-w-3xl leading-relaxed text-slate-600">{{ $venue->description }}</p>

        <div class="mt-6 flex flex-wrap gap-3 text-sm">
            <span class="chip bg-white px-3 py-1.5 text-slate-600 ring-slate-200"><x-icon name="building" class="h-4 w-4 text-brand-500"/>{{ $venue->halls->count() }} halls</span>
            <span class="chip bg-white px-3 py-1.5 text-slate-600 ring-slate-200"><x-icon name="users" class="h-4 w-4 text-brand-500"/>Up to @num($venue->halls->max('max_capacity')) guests</span>
            <span class="chip bg-white px-3 py-1.5 text-slate-600 ring-slate-200"><x-icon name="clock" class="h-4 w-4 text-brand-500"/>{{ $venue->hours() }}</span>
            <a href="{{ $venue->mapUrl() }}" target="_blank" rel="noopener" class="chip bg-brand-50 px-3 py-1.5 text-brand-700 ring-brand-100">Open in Maps <x-icon name="external" class="h-3.5 w-3.5"/></a>
        </div>

        {{-- Hall comparison --}}
        <h2 id="halls" class="mt-12 font-display text-2xl font-semibold text-ink">Compare halls</h2>
        <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/60"><tr><th class="th">Hall</th><th class="th">Type</th><th class="th">Guests</th><th class="th">Price</th><th class="th">Buffers</th><th class="th"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($venue->halls as $hall)
                        <tr class="hover:bg-brand-50/30">
                            <td class="td"><p class="font-bold text-ink">{{ $hall->name }}</p><p class="text-xs text-slate-400">{{ implode(' · ', array_slice($hall->facilityList(), 0, 3)) }}</p></td>
                            <td class="td">{{ $hall->space_type->label() }}</td>
                            <td class="td whitespace-nowrap">@num($hall->min_guests)–@num($hall->max_capacity)</td>
                            <td class="td whitespace-nowrap font-semibold text-ink">{{ $hall->priceLabel() }}</td>
                            <td class="td whitespace-nowrap text-xs">{{ $hall->setup_minutes }}m setup · {{ $hall->cleanup_minutes }}m cleanup</td>
                            <td class="td text-right"><a href="{{ route('halls.show', [$venue, $hall] + array_filter($query)) }}" class="btn btn-primary btn-sm">Check dates</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
            @foreach ($venue->halls as $hall)
                <a href="{{ route('halls.show', [$venue, $hall] + array_filter($query)) }}" class="group card overflow-hidden">
                    <x-cover :image="$hall->coverUrl()" :seed="$hall->id + 2" :title="$hall->name" class="aspect-[16/9]">
                        <span class="absolute right-3 top-3 chip bg-white/90 text-ink ring-white">{{ $hall->space_type->label() }}</span>
                    </x-cover>
                    <div class="p-5">
                        <h3 class="font-display text-lg font-semibold text-ink group-hover:text-brand-700">{{ $hall->name }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $hall->capacityLabel() }} · <span class="font-semibold text-ink">{{ $hall->priceLabel() }}</span></p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Packages --}}
        @if ($venue->packages->isNotEmpty())
            <h2 class="mt-14 font-display text-2xl font-semibold text-ink">Packages at {{ $venue->name }}</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                @foreach ($venue->packages as $i => $package)
                    <div class="card p-5 {{ $i === 1 ? 'ring-2 ring-accent-300' : '' }}">
                        @if ($i === 1)<span class="chip bg-accent-100 text-accent-800 ring-accent-200">Most chosen</span>@endif
                        <h3 class="mt-2 font-display text-lg font-semibold text-ink">{{ $package->name }}</h3>
                        <p class="mt-1 text-xl font-bold text-brand-700">{{ $package->priceLabel() }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ $package->description }}</p>
                        <ul class="mt-4 space-y-1.5 text-sm">
                            @foreach ((array) $package->inclusions as $inc)
                                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500"/>{{ $inc }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Enquiry --}}
    <aside class="lg:sticky lg:top-24 lg:self-start">
        <div class="card p-6">
            <h2 class="font-display text-xl font-semibold text-ink">Ask {{ $venue->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">Not sure which hall? Send an enquiry and the venue team will call you.</p>
            <form method="POST" action="{{ route('venues.enquiry', $venue) }}" class="mt-5 space-y-3.5">
                @csrf
                <x-field name="name" label="Your name" required/>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="phone" label="Phone" required placeholder="+91"/>
                    <x-field name="guests" type="number" label="Guests" :value="$query['guests'] ?? null"/>
                </div>
                <x-field name="email" type="email" label="Email"/>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="event_date" type="date" label="Date" :value="$query['date'] ?? null" min="{{ now()->toDateString() }}"/>
                    <x-select name="event_type_id" label="Occasion" :options="$eventTypes->pluck('name', 'id')" placeholder="Select"/>
                </div>
                <x-select name="hall_id" label="Preferred hall" :options="$venue->halls->pluck('name', 'id')" placeholder="Any hall"/>
                <x-textarea name="message" label="Message" rows="3" placeholder="Anything we should know?"/>
                <button class="btn btn-accent w-full">Send enquiry</button>
            </form>
            <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                @if ($venue->contact_phone)<p class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 text-brand-500"/>{{ $venue->contact_phone }}</p>@endif
                @if ($venue->contact_email)<p class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 text-brand-500"/>{{ $venue->contact_email }}</p>@endif
            </div>
        </div>
    </aside>
</section>
@endsection
