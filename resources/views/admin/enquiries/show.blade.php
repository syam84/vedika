@extends('layouts.admin')
@section('title', 'Enquiry · '.$enquiry->name)

@section('header')
    <div>
        <span class="chip {{ $enquiry->status->badge() }}">{{ $enquiry->status->label() }}</span>
        <h1 class="mt-1.5 font-display text-3xl font-medium text-ink">{{ $enquiry->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $enquiry->venue->name }} · received {{ $enquiry->created_at->format('d M Y, g:i A') }} via {{ \Illuminate\Support\Str::headline($enquiry->source) }}</p>
    </div>
    @if ($enquiry->booking)
        <a href="{{ route('admin.bookings.show', $enquiry->booking) }}" class="btn btn-ghost">View booking {{ $enquiry->booking->reference }}</a>
    @else
        <a href="{{ route('admin.bookings.create', ['enquiry' => $enquiry->id]) }}" class="btn btn-primary"><x-icon name="bookings" class="h-4 w-4"/>Convert to booking</a>
    @endif
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-6">
        <section class="card grid gap-px overflow-hidden bg-slate-100 sm:grid-cols-4">
            @foreach ([
                ['Occasion', $enquiry->eventType?->name ?? '—'],
                ['Preferred date', $enquiry->event_date?->format('d M Y') ?? 'Flexible'],
                ['Guests', $enquiry->guests ? \App\Support\Format::number($enquiry->guests) : '—'],
                ['Hall', $enquiry->hall?->name ?? 'Any'],
            ] as [$l, $v])
                <div class="bg-white p-5"><p class="text-xs font-semibold text-slate-400">{{ $l }}</p><p class="mt-1 font-bold text-ink">{{ $v }}</p></div>
            @endforeach
        </section>
        @if ($enquiry->message)<section class="card p-5"><h2 class="font-bold text-ink">Message</h2><p class="mt-2 text-sm leading-relaxed">{{ $enquiry->message }}</p></section>@endif

        <section class="card">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Follow-up log</h2></div>
            <form method="POST" action="{{ route('admin.enquiries.communications.store', $enquiry) }}" class="space-y-3 border-b border-slate-100 p-5">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-select name="channel" label="Channel" :options="collect(\App\Models\Communication::CHANNELS)->except('system')" value="call"/>
                    <x-select name="direction" label="Direction" :options="['outbound' => 'To customer', 'inbound' => 'From customer', 'internal' => 'Internal']"/>
                </div>
                <x-textarea name="body" rows="2" placeholder="Shared brochure on WhatsApp; site visit Saturday 11 AM." required/>
                <div class="text-right"><button class="btn btn-primary btn-sm">Log</button></div>
            </form>
            <ul class="divide-y divide-slate-100">
                @forelse ($enquiry->communications as $c)
                    <li class="px-5 py-3.5"><p class="text-xs text-slate-400"><span class="font-semibold text-slate-600">{{ $c->user?->name ?? 'System' }}</span> · {{ $c->channelLabel() }} · {{ $c->created_at->format('d M, g:i A') }}</p><p class="text-sm">{{ $c->body }}</p></li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-400">No follow-ups yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <aside class="space-y-6">
        <section class="card p-5 text-sm">
            <h3 class="font-bold text-ink">Contact</h3>
            <p class="mt-3 flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 text-brand-500"/>{{ $enquiry->phone }}</p>
            @if ($enquiry->email)<p class="mt-2 flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 text-brand-500"/>{{ $enquiry->email }}</p>@endif
            @if ($enquiry->customer)<a href="{{ route('admin.customers.show', $enquiry->customer) }}" class="btn btn-ghost btn-sm mt-4 w-full">Customer profile</a>@endif
        </section>
        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h3 class="font-bold text-ink">Manage</h3>
            <x-select name="status" label="Status" :options="\App\Enums\EnquiryStatus::options()" :value="$enquiry->status"/>
            <x-select name="assigned_to" label="Assigned to" :options="$staff->pluck('name', 'id')" :value="$enquiry->assigned_to" placeholder="Unassigned"/>
            <x-field name="follow_up_at" type="datetime-local" label="Next follow-up" :value="$enquiry->follow_up_at?->format('Y-m-d\TH:i')"/>
            <button class="btn btn-primary w-full">Update</button>
        </form>
    </aside>
</div>
@endsection
