@extends('layouts.admin')
@section('title', 'Bookings')

@section('header')
    <div>
        <p class="eyebrow">{{ $selectedVenue?->name ?? 'All venues' }}</p>
        <h1 class="mt-1 font-display text-3xl font-medium text-ink">Bookings</h1>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>New booking</a>
@endsection

@section('content')
<div class="card">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
        <div class="inline-flex rounded-xl bg-slate-100 p-1 text-sm font-semibold">
            @foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $k => $l)
                <button name="when" value="{{ $k }}" class="rounded-lg px-3 py-1.5 {{ $when === $k ? 'bg-white text-ink shadow-sm' : 'text-slate-500' }}">{{ $l }}</button>
            @endforeach
        </div>
        <div class="min-w-[220px] flex-1"><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search reference, name or phone" class="input"></div>
        <select name="status" class="input w-44" onchange="this.form.submit()"><option value="">Any status</option>
            @foreach (\App\Enums\BookingStatus::options() as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach
        </select>
        <select name="hall_id" class="input w-48" onchange="this.form.submit()"><option value="">Any hall</option>
            @foreach ($halls as $h)<option value="{{ $h->id }}" @selected((string) ($filters['hall_id'] ?? '') === (string) $h->id)>{{ $h->name }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input w-40" title="From">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input w-40" title="To">
        <button class="btn btn-ghost" name="when" value="{{ $when }}"><x-icon name="search" class="h-4 w-4"/>Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/60"><tr>
                <th class="th">Event</th><th class="th">Customer</th><th class="th">Venue · Hall</th><th class="th text-right">Guests</th><th class="th">Status</th><th class="th text-right">Total</th><th class="th text-right">Balance</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bookings as $b)
                    <tr class="cursor-pointer hover:bg-brand-50/30" onclick="window.location='{{ route('admin.bookings.show', $b) }}'">
                        <td class="td whitespace-nowrap">
                            <p class="font-bold text-ink">{{ $b->start_at->format('D, d M Y') }}</p>
                            <p class="text-xs text-slate-400">{{ $b->sessionLabel() }} · {{ $b->timeRange() }} · <span class="font-mono">{{ $b->reference }}</span></p>
                        </td>
                        <td class="td"><p class="font-semibold text-ink">{{ $b->customer->name }}</p><p class="text-xs text-slate-400">{{ $b->eventType?->name }} · {{ $b->customer->phone }}</p></td>
                        <td class="td"><p class="font-semibold text-ink">{{ $b->hall->name }}</p><p class="text-xs text-slate-400">{{ $b->venue->name }}</p></td>
                        <td class="td text-right">@num($b->guests)</td>
                        <td class="td"><x-status :status="$b->status"/></td>
                        <td class="td whitespace-nowrap text-right font-semibold text-ink">@inr($b->total)</td>
                        <td class="td whitespace-nowrap text-right {{ $b->balance() > 0 ? 'text-accent-700 font-semibold' : 'text-emerald-600' }}">{{ $b->balance() > 0 ? \App\Support\Format::inr($b->balance()) : 'Paid' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-14 text-center text-sm text-slate-400">No bookings match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $bookings->links() }}</div>
</div>
@endsection
