@extends('layouts.admin')
@section('title', 'Customers')

@section('header')
    <div><p class="eyebrow">{{ $currentOrganization->name }}</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Customers</h1></div>
    <form method="GET" class="w-72"><input name="q" value="{{ $term }}" placeholder="Search name, phone, email" class="input"></form>
@endsection

@section('content')
<div class="card overflow-hidden">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50/60"><tr><th class="th">Customer</th><th class="th">Contact</th><th class="th text-right">Bookings</th><th class="th">Latest event</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($customers as $c)
                <tr class="cursor-pointer hover:bg-brand-50/30" onclick="window.location='{{ route('admin.customers.show', $c) }}'">
                    <td class="td"><div class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">{{ $c->initials() }}</span><span class="font-bold text-ink">{{ $c->name }}</span></div></td>
                    <td class="td"><p>{{ $c->phone }}</p><p class="text-xs text-slate-400">{{ $c->email }}</p></td>
                    <td class="td text-right font-semibold text-ink">{{ $c->bookings_count }}</td>
                    <td class="td">{{ $c->bookings_max_event_date ? \Carbon\Carbon::parse($c->bookings_max_event_date)->format('d M Y') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-14 text-center text-sm text-slate-400">No customers found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-slate-100 px-4 py-3">{{ $customers->links() }}</div>
</div>
@endsection
