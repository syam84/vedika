@extends('layouts.site')
@section('title', 'Request received')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-16 sm:px-6">
    <div class="card overflow-hidden text-center">
        <div class="bg-gradient-to-br from-brand-50 via-white to-accent-50 px-8 py-10">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50"><x-icon name="check" class="h-8 w-8"/></span>
            <h1 class="mt-6 font-display text-3xl font-medium text-ink">Your request is in</h1>
            <p class="mt-2 text-slate-500">{{ $booking->venue->name }} will confirm availability and contact you shortly.</p>
            <p class="mt-5 inline-flex rounded-full bg-white px-4 py-1.5 font-mono text-sm font-bold text-ink ring-1 ring-slate-200">{{ $booking->reference }}</p>
        </div>
        <dl class="divide-y divide-slate-100 text-left text-sm">
            @foreach ([
                'Venue' => $booking->venue->name.', '.$booking->venue->city,
                'Hall' => $booking->hall->name,
                'Date' => $booking->start_at->format('l, d F Y'),
                'Session' => $booking->sessionLabel().' · '.$booking->timeRange(),
                'Guests' => \App\Support\Format::number($booking->guests),
                'Occasion' => $booking->eventType?->name ?? '—',
                'Package' => $booking->package?->name ?? 'Hall only',
                'Estimated total' => \App\Support\Format::inr($booking->total).' (incl. tax)',
            ] as $label => $value)
                <div class="flex justify-between gap-6 px-8 py-3.5"><dt class="text-slate-400">{{ $label }}</dt><dd class="text-right font-semibold text-ink">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <div class="flex flex-wrap justify-center gap-3 border-t border-slate-100 p-6">
            <a href="{{ route('venues.show', $booking->venue) }}" class="btn btn-ghost">Back to venue</a>
            @auth<a href="{{ route('portal.bookings') }}" class="btn btn-primary">My bookings</a>@else<a href="{{ route('register') }}" class="btn btn-primary">Create an account to track it</a>@endauth
        </div>
    </div>
</section>
@endsection
