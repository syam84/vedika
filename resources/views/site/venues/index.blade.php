@extends('layouts.site')
@section('title', 'Venues'.(! empty($filters['location']) ? ' in '.$filters['location'] : ''))

@php
    $date = ! empty($filters['date']) ? \Carbon\Carbon::parse($filters['date']) : null;
    $statusStyles = [
        'free' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'pending' => 'bg-accent-50 text-accent-800 ring-accent-200',
        'booked' => 'bg-slate-100 text-slate-400 ring-slate-200 line-through',
        'blocked' => 'bg-slate-100 text-slate-400 ring-slate-200 line-through',
        'past' => 'bg-slate-100 text-slate-400 ring-slate-200',
    ];
@endphp

@section('content')
<section class="border-b border-slate-200/70 bg-gradient-to-b from-brand-50/70 to-transparent">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        @include('partials.search-form', ['filters' => $filters, 'cities' => $cities])
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl font-medium text-ink">
                {{ $venues->count() }} {{ \Illuminate\Support\Str::plural('venue', $venues->count()) }}
                @if (! empty($filters['location'])) in {{ $filters['location'] }} @endif
            </h1>
            <p class="mt-1.5 text-sm text-slate-500">
                {{ $hallCount }} matching {{ \Illuminate\Support\Str::plural('hall', $hallCount) }}
                @if (! empty($filters['guests'])) · fits @num($filters['guests']) guests @endif
                @if (! empty($filters['type'])) · {{ \App\Enums\SpaceType::from($filters['type'])->label() }} @endif
                @if ($date) · free on <span class="font-semibold text-ink">{{ $date->format('D, d M Y') }}</span> @endif
            </p>
        </div>
        @if (array_filter($filters))
            <a href="{{ route('venues.index') }}" class="text-sm font-semibold text-brand-700">Clear filters</a>
        @endif
    </div>

    <div class="mt-8 space-y-6">
        @forelse ($venues as $venue)
            <article class="card overflow-hidden md:flex">
                <a href="{{ route('venues.show', [$venue] + array_filter(['date' => $filters['date'] ?? null, 'guests' => $filters['guests'] ?? null])) }}" class="block md:w-80 md:shrink-0">
                    <x-cover :image="$venue->coverUrl()" :seed="$venue->id" :title="$venue->name" class="aspect-[16/10] h-full md:aspect-auto md:min-h-[260px]"/>
                </a>
                <div class="flex-1 p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-brand-600"><x-icon name="pin" class="h-3.5 w-3.5"/>{{ $venue->location() }}</p>
                            <h2 class="mt-1 font-display text-2xl font-semibold text-ink"><a href="{{ route('venues.show', $venue) }}" class="hover:text-brand-700">{{ $venue->name }}</a></h2>
                            <p class="mt-1.5 line-clamp-2 max-w-2xl text-sm text-slate-500">{{ $venue->description }}</p>
                        </div>
                        <a href="{{ route('venues.show', [$venue] + array_filter(['date' => $filters['date'] ?? null, 'guests' => $filters['guests'] ?? null])) }}" class="btn btn-ghost btn-sm">View venue <x-icon name="arrow" class="h-3.5 w-3.5"/></a>
                    </div>

                    <div class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-100">
                        @foreach ($venue->halls as $hall)
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3.5">
                                <div class="min-w-[180px] flex-1">
                                    <p class="font-bold text-ink">{{ $hall->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $hall->space_type->label() }} · {{ $hall->capacityLabel() }}</p>
                                </div>
                                @if ($hall->availabilityForDate)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($hall->availabilityForDate['sessions'] as $s)
                                            @continue($s['key'] === 'full_day')
                                            <span class="chip {{ $statusStyles[$s['status']] }}">{{ $s['label'] }}{{ $s['status'] === 'pending' ? ' · requested' : '' }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <p class="text-sm"><span class="font-bold text-ink">{{ $hall->priceLabel() }}</span></p>
                                <a href="{{ route('halls.show', [$venue, $hall] + array_filter(['date' => $filters['date'] ?? null, 'guests' => $filters['guests'] ?? null])) }}" class="btn btn-primary btn-sm">Check & book</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>
        @empty
            <div class="card grid place-items-center px-6 py-16 text-center">
                <span class="grid h-14 w-14 place-items-center rounded-2xl bg-accent-100 text-accent-700"><x-icon name="search" class="h-6 w-6"/></span>
                <h2 class="mt-4 font-display text-xl font-semibold text-ink">No halls match those filters</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">Try another date, a nearby city, or a smaller guest count.</p>
                <a href="{{ route('venues.index') }}" class="btn btn-ghost mt-5">See all venues</a>
            </div>
        @endforelse
    </div>
</section>
@endsection
