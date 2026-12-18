@extends('layouts.admin')
@section('title', $customer->name)

@section('header')
    <div class="flex items-center gap-4">
        <span class="grid h-14 w-14 place-items-center rounded-full bg-accent-200 text-lg font-bold text-ink">{{ $customer->initials() }}</span>
        <div><h1 class="font-display text-3xl font-medium text-ink">{{ $customer->name }}</h1><p class="text-sm text-slate-500">{{ $customer->phone }} · {{ $customer->email }}</p></div>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>New booking</a>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_380px]">
    <div class="space-y-6">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Bookings</h2></div>
            <table class="min-w-full divide-y divide-slate-100">
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $b)
                        <tr class="cursor-pointer hover:bg-brand-50/30" onclick="window.location='{{ route('admin.bookings.show', $b) }}'">
                            <td class="td"><p class="font-bold text-ink">{{ $b->start_at->format('d M Y') }}</p><p class="font-mono text-xs text-slate-400">{{ $b->reference }}</p></td>
                            <td class="td"><p class="font-semibold text-ink">{{ $b->hall->name }}</p><p class="text-xs text-slate-400">{{ $b->venue->name }}</p></td>
                            <td class="td"><x-status :status="$b->status"/></td>
                            <td class="td text-right"><p class="font-semibold text-ink">@inr($b->total)</p><p class="text-xs text-slate-400">bal. @inr($b->balance())</p></td>
                        </tr>
                    @empty
                        <tr><td class="px-5 py-6 text-sm text-slate-400">No bookings at your venues.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section class="card">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Enquiries</h2></div>
            <ul class="divide-y divide-slate-100">
                @forelse ($enquiries as $e)
                    <li><a href="{{ route('admin.enquiries.show', $e) }}" class="flex items-center justify-between px-5 py-3.5 hover:bg-brand-50/30"><span class="text-sm"><b class="text-ink">{{ $e->venue->name }}</b> · {{ $e->event_date?->format('d M Y') ?? 'Date open' }}</span><span class="chip {{ $e->status->badge() }}">{{ $e->status->label() }}</span></a></li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-400">No enquiries.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <section class="card self-start">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Communication history</h2></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($communications as $c)
                <li class="px-5 py-3"><p class="text-xs text-slate-400">{{ $c->channelLabel() }} · {{ $c->created_at->format('d M Y') }} · {{ $c->user?->name ?? 'System' }}</p><p class="text-sm">{{ $c->body }}</p></li>
            @empty
                <li class="px-5 py-6 text-sm text-slate-400">Nothing logged.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
