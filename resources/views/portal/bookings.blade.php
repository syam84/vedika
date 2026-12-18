@extends('layouts.site')
@section('title', 'My bookings')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
    <p class="eyebrow">Hello {{ auth()->user()->name }}</p>
    <h1 class="mt-2 font-display text-3xl font-medium text-ink">My bookings</h1>

    <div class="mt-8 space-y-4">
        @forelse ($bookings as $booking)
            <article class="card flex flex-col gap-5 p-5 sm:flex-row">
                <x-cover :seed="$booking->hall_id + 2" :title="$booking->hall->name" class="aspect-[16/10] rounded-xl sm:w-48 sm:shrink-0"/>
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status :status="$booking->status"/>
                        <span class="font-mono text-xs text-slate-400">{{ $booking->reference }}</span>
                    </div>
                    <h2 class="mt-2 font-display text-xl font-semibold text-ink">{{ $booking->hall->name }} · {{ $booking->venue->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $booking->start_at->format('l, d M Y') }} · {{ $booking->sessionLabel() }} ({{ $booking->timeRange() }}) · @num($booking->guests) guests</p>
                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                        <span>Total <span class="font-bold text-ink">@inr($booking->total)</span></span>
                        <span>Paid <span class="font-bold text-emerald-700">@inr($booking->paidAmount())</span></span>
                        <span>Balance <span class="font-bold text-ink">@inr($booking->balance())</span></span>
                    </div>
                </div>
            </article>
        @empty
            <div class="card p-10 text-center">
                <p class="text-slate-500">No bookings linked to your account yet.</p>
                <a href="{{ route('venues.index') }}" class="btn btn-accent mt-4">Find a venue</a>
            </div>
        @endforelse
    </div>
</section>
@endsection
