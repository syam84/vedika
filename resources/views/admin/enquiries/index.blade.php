@extends('layouts.admin')
@section('title', 'Enquiries')

@section('header')
    <div><p class="eyebrow">{{ $selectedVenue?->name ?? 'All venues' }}</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Enquiries</h1></div>
    <a href="{{ route('admin.enquiries.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>Register enquiry</a>
@endsection

@section('content')
<div class="card">
    <div class="flex flex-wrap gap-1 border-b border-slate-100 p-3 text-sm font-semibold">
        @foreach (['open' => 'Open'] + \App\Enums\EnquiryStatus::options() + ['all' => 'All'] as $k => $l)
            <a href="{{ route('admin.enquiries.index', ['status' => $k]) }}" class="rounded-lg px-3 py-1.5 {{ $status === $k ? 'bg-brand-50 text-brand-700' : 'text-slate-500 hover:bg-slate-50' }}">{{ $l }}</a>
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/60"><tr><th class="th">Name</th><th class="th">Venue · Hall</th><th class="th">Event</th><th class="th">Source</th><th class="th">Assigned</th><th class="th">Status</th><th class="th">Received</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($enquiries as $e)
                    <tr class="cursor-pointer hover:bg-brand-50/30" onclick="window.location='{{ route('admin.enquiries.show', $e) }}'">
                        <td class="td"><p class="font-bold text-ink">{{ $e->name }}</p><p class="text-xs text-slate-400">{{ $e->phone }}</p></td>
                        <td class="td"><p class="font-semibold text-ink">{{ $e->venue->name }}</p><p class="text-xs text-slate-400">{{ $e->hall?->name ?? 'Any hall' }}</p></td>
                        <td class="td"><p>{{ $e->eventType?->name ?? '—' }}</p><p class="text-xs text-slate-400">{{ $e->event_date?->format('d M Y') ?? 'Date open' }}{{ $e->guests ? ' · '.$e->guests.' guests' : '' }}</p></td>
                        <td class="td">{{ \Illuminate\Support\Str::headline($e->source) }}</td>
                        <td class="td">{{ $e->assignee?->name ?? '—' }}</td>
                        <td class="td"><span class="chip {{ $e->status->badge() }}">{{ $e->status->label() }}</span></td>
                        <td class="td whitespace-nowrap text-xs">{{ $e->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-14 text-center text-sm text-slate-400">No enquiries here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $enquiries->links() }}</div>
</div>
@endsection
