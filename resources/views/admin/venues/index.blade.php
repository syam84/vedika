@extends('layouts.admin')
@section('title', 'Venues')

@section('header')
    <div><p class="eyebrow">{{ $currentOrganization->name }}</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Venues & halls</h1></div>
    @can('create', \App\Models\Venue::class)<a href="{{ route('admin.venues.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>Add venue</a>@endcan
@endsection

@section('content')
<div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($venues as $venue)
        <a href="{{ route('admin.venues.show', $venue) }}" class="group card overflow-hidden transition hover:shadow-lg">
            <x-cover :image="$venue->coverUrl()" :seed="$venue->id" :title="$venue->name" class="aspect-[16/9]">
                <span class="absolute left-3 top-3 chip {{ $venue->isActive() ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">{{ ucfirst($venue->status) }}</span>
            </x-cover>
            <div class="p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-brand-600">{{ $venue->city }}</p>
                <h2 class="mt-1 font-display text-xl font-semibold text-ink group-hover:text-brand-700">{{ $venue->name }}</h2>
                <div class="mt-4 flex gap-6 border-t border-slate-100 pt-4 text-sm">
                    <span><b class="text-ink">{{ $venue->halls_count }}</b> halls</span>
                    <span><b class="text-ink">{{ $venue->upcoming_count }}</b> upcoming</span>
                    <span class="ml-auto font-mono text-xs text-slate-400">/{{ $venue->slug }}</span>
                </div>
            </div>
        </a>
    @endforeach
</div>
@endsection
