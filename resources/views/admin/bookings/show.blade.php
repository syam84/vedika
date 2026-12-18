@extends('layouts.admin')
@section('title', $booking->reference)
@use('App\Enums\BookingStatus', 'S')
@php
    $u = auth()->user();
    $paid = $booking->paidAmount();
    $balance = $booking->balance();
    $pct = $booking->total > 0 ? min(100, round($paid / $booking->total * 100)) : 0;
@endphp

@section('header')
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-mono text-sm font-bold text-slate-400">{{ $booking->reference }}</span>
            <x-status :status="$booking->status"/>
            @if ($booking->status === S::Tentative && $booking->hold_expires_at)
                <span class="chip bg-orange-50 text-orange-700 ring-orange-200">Hold {{ $booking->hold_expires_at->isPast() ? 'expired' : 'until '.$booking->hold_expires_at->format('d M, g:i A') }}</span>
            @endif
        </div>
        <h1 class="mt-1.5 font-display text-3xl font-medium text-ink">{{ $booking->customer->name }} · {{ $booking->eventType?->name ?? 'Event' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $booking->start_at->format('l, d F Y') }} · {{ $booking->hall->name }}, {{ $booking->venue->name }}</p>
    </div>
    <div class="flex flex-wrap gap-2" x-data="{ cancel: false }">
        @can('confirm', $booking)
            @if ($booking->status === S::Requested)
                <form method="POST" action="{{ route('admin.bookings.transition', $booking) }}">@csrf<input type="hidden" name="action" value="hold"><button class="btn btn-ghost">Place hold</button></form>
            @endif
            @if (in_array($booking->status, [S::Requested, S::Tentative], true))
                <form method="POST" action="{{ route('admin.bookings.transition', $booking) }}">@csrf<input type="hidden" name="action" value="confirm"><button class="btn btn-primary"><x-icon name="check" class="h-4 w-4"/>Confirm booking</button></form>
            @endif
        @endcan
        @can('update', $booking)
            @if (! in_array($booking->status, [S::Cancelled, S::Completed], true))
                <a href="{{ route('admin.bookings.edit', $booking) }}" class="btn btn-ghost">Edit</a>
            @endif
        @endcan
        @can('cancel', $booking)
            @if ($booking->status === S::Confirmed && $booking->end_at->isPast())
                <form method="POST" action="{{ route('admin.bookings.transition', $booking) }}">@csrf<input type="hidden" name="action" value="complete"><button class="btn btn-ghost">Mark completed</button></form>
            @endif
            @if (in_array($booking->status, [S::Requested, S::Tentative, S::Confirmed], true))
                <button class="btn btn-danger" @click="cancel = true">Cancel</button>
                <div x-show="cancel" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink/30 p-4" @keydown.escape.window="cancel=false">
                    <form method="POST" action="{{ route('admin.bookings.transition', $booking) }}" class="card w-full max-w-md p-6" @click.outside="cancel=false">
                        @csrf<input type="hidden" name="action" value="cancel">
                        <h3 class="font-display text-xl font-semibold text-ink">Cancel {{ $booking->reference }}?</h3>
                        <p class="mt-1 text-sm text-slate-500">The slot in {{ $booking->hall->name }} becomes available again.</p>
                        <x-field name="reason" label="Reason" wrap="mt-4" placeholder="Customer changed date"/>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn btn-ghost" @click="cancel=false">Keep booking</button><button class="btn btn-danger">Cancel booking</button></div>
                    </form>
                </div>
            @endif
        @endcan
    </div>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-6">
        <section class="card grid gap-px overflow-hidden bg-slate-100 sm:grid-cols-4">
            @foreach ([
                ['Date', $booking->start_at->format('d M Y'), $booking->start_at->format('l')],
                ['Session', $booking->sessionLabel(), $booking->timeRange()],
                ['Hall reserved', $booking->block_start_at->format('g:i A').' – '.$booking->block_end_at->format('g:i A'), 'incl. setup & cleanup'],
                ['Guests', \App\Support\Format::number($booking->guests), 'capacity '.\App\Support\Format::number($booking->hall->max_capacity)],
            ] as [$label, $value, $sub])
                <div class="bg-white p-5"><p class="text-xs font-semibold text-slate-400">{{ $label }}</p><p class="mt-1 font-bold text-ink">{{ $value }}</p><p class="text-xs text-slate-400">{{ $sub }}</p></div>
            @endforeach
        </section>

        {{-- Payments --}}
        <section class="card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-ink">Payments</h2>
                <div class="flex items-center gap-3 text-sm"><span>Paid <b class="text-emerald-700">@inr($paid)</b></span><span>Balance <b class="{{ $balance > 0 ? 'text-accent-700' : 'text-emerald-700' }}">@inr($balance)</b></span></div>
            </div>
            <div class="px-5 pt-4"><div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-500" style="width: {{ $pct }}%"></div></div></div>
            <table class="mt-2 min-w-full divide-y divide-slate-100">
                <tbody class="divide-y divide-slate-100">
                    @forelse ($booking->payments as $p)
                        <tr><td class="td">{{ $p->paid_at->format('d M Y') }}</td><td class="td">{{ \App\Models\Payment::TYPES[$p->type] ?? $p->type }}</td><td class="td">{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }} <span class="text-xs text-slate-400">{{ $p->reference }}</span></td><td class="td text-xs text-slate-400">{{ $p->recorder?->name }}</td><td class="td text-right font-semibold {{ $p->type === 'refund' ? 'text-rose-600' : 'text-ink' }}">{{ $p->type === 'refund' ? '−' : '' }}@inr($p->amount)</td></tr>
                    @empty
                        <tr><td class="px-5 py-6 text-sm text-slate-400">No payments yet. Suggested advance: <b class="text-ink">@inr($booking->total * ($booking->venue->setting('advance_percent', 30) / 100))</b> ({{ $booking->venue->setting('advance_percent', 30) }}%).</td></tr>
                    @endforelse
                </tbody>
            </table>
            @can('recordPayment', $booking)
                @if ($booking->status !== S::Cancelled || $paid > 0)
                    <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/50 p-5 sm:grid-cols-6">
                        @csrf
                        <x-field name="amount" type="number" step="0.01" label="Amount" required :value="$balance > 0 ? round($balance) : null" wrap="sm:col-span-1"/>
                        <x-select name="type" label="Type" :options="\App\Models\Payment::TYPES" :value="$paid > 0 ? 'installment' : 'advance'"/>
                        <x-select name="method" label="Method" :options="\App\Models\Payment::METHODS"/>
                        <x-field name="paid_at" type="date" label="Date" required :value="now()->toDateString()"/>
                        <x-field name="reference" label="Ref / UTR"/>
                        <div class="flex items-end"><button class="btn btn-primary w-full">Record</button></div>
                    </form>
                @endif
            @endcan
        </section>

        {{-- Run sheet --}}
        <section class="card">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Event run sheet</h2><p class="text-xs text-slate-400">The schedule within this booking</p></div>
            <ol class="relative mx-5 my-4 border-l-2 border-brand-100">
                @forelse ($booking->events as $e)
                    <li class="mb-4 ml-5">
                        <span class="absolute -left-[7px] mt-1.5 h-3 w-3 rounded-full border-2 border-white bg-brand-500"></span>
                        <div class="flex items-start justify-between gap-3">
                            <div><p class="text-sm font-bold text-ink">{{ $e->start_at->format('g:i A') }}{{ $e->end_at ? ' – '.$e->end_at->format('g:i A') : '' }} · {{ $e->title }}</p>
                                <p class="text-xs text-slate-500">{{ $e->coordinator ? 'Coordinator: '.$e->coordinator : '' }} {{ $e->notes }}</p></div>
                            @can('update', $booking)
                                <form method="POST" action="{{ route('admin.bookings.events.destroy', [$booking, $e]) }}">@csrf @method('DELETE')<button class="text-slate-300 hover:text-rose-500"><x-icon name="x" class="h-4 w-4"/></button></form>
                            @endcan
                        </div>
                    </li>
                @empty
                    <li class="ml-5 py-2 text-sm text-slate-400">No schedule items yet.</li>
                @endforelse
            </ol>
            @can('update', $booking)
                <form method="POST" action="{{ route('admin.bookings.events.store', $booking) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/50 p-5 sm:grid-cols-6">
                    @csrf
                    <x-field name="title" label="Item" placeholder="Muhurtham" required wrap="sm:col-span-2"/>
                    <x-field name="start_time" type="time" label="Start" required/>
                    <x-field name="end_time" type="time" label="End"/>
                    <x-field name="coordinator" label="Coordinator"/>
                    <div class="flex items-end"><button class="btn btn-ghost w-full">Add</button></div>
                </form>
            @endcan
        </section>

        {{-- Communication --}}
        <section class="card" x-data="{ channel: 'whatsapp' }">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Client communication</h2></div>
            @can('communicate', $booking)
                <form method="POST" action="{{ route('admin.bookings.communications.store', $booking) }}" class="space-y-3 border-b border-slate-100 p-5">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div><label class="label">Channel</label><select name="channel" x-model="channel" class="input">@foreach (\App\Models\Communication::CHANNELS as $k => $l)@continue($k === 'system')<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <x-select name="direction" label="Direction" :options="['outbound' => 'To customer', 'inbound' => 'From customer', 'internal' => 'Internal']"/>
                        <x-field name="subject" label="Subject" x-show="channel==='email'" placeholder="Your booking at {{ $booking->venue->name }}"/>
                    </div>
                    <x-textarea name="body" rows="3" placeholder="Called to confirm decor timing; customer will send the advance by Friday." required/>
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm" x-show="channel==='email'"><input type="checkbox" name="send_email" value="1" class="rounded border-slate-300 text-brand-600"> Also email to {{ $booking->customer->email ?: 'customer (no email on file)' }}</label>
                        <button class="btn btn-primary btn-sm ml-auto">Save</button>
                    </div>
                </form>
            @endcan
            <ul class="divide-y divide-slate-100">
                @forelse ($booking->communications as $c)
                    <li class="flex gap-3 px-5 py-3.5">
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $c->channel === 'system' ? 'bg-slate-100 text-slate-400' : 'bg-brand-50 text-brand-600' }}"><x-icon :name="$c->channel === 'email' ? 'mail' : ($c->channel === 'call' ? 'phone' : ($c->channel === 'system' ? 'settings' : 'chat'))" class="h-4 w-4"/></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-slate-400"><span class="font-semibold text-slate-600">{{ $c->user?->name ?? 'System' }}</span> · {{ $c->channelLabel() }} · {{ ucfirst($c->direction) }} · {{ $c->created_at->format('d M, g:i A') }}</p>
                            @if ($c->subject)<p class="text-sm font-semibold text-ink">{{ $c->subject }}</p>@endif
                            <p class="text-sm text-slate-600">{{ $c->body }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-400">No messages yet.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="card p-5">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-full bg-accent-200 font-bold text-ink">{{ $booking->customer->initials() }}</span>
                <div><a href="{{ route('admin.customers.show', $booking->customer) }}" class="font-bold text-ink hover:text-brand-700">{{ $booking->customer->name }}</a><p class="text-xs text-slate-400">Customer</p></div>
            </div>
            <div class="mt-4 space-y-2 text-sm">
                @if ($booking->customer->phone)<a href="tel:{{ $booking->customer->phone }}" class="flex items-center gap-2 hover:text-brand-700"><x-icon name="phone" class="h-4 w-4 text-brand-500"/>{{ $booking->customer->phone }}</a>@endif
                @if ($booking->customer->email)<a href="mailto:{{ $booking->customer->email }}" class="flex items-center gap-2 hover:text-brand-700"><x-icon name="mail" class="h-4 w-4 text-brand-500"/>{{ $booking->customer->email }}</a>@endif
                @if ($booking->customer->phone)<a href="https://wa.me/{{ preg_replace('/\D/', '', $booking->customer->phone) }}" target="_blank" class="btn btn-ghost btn-sm mt-2 w-full">Open WhatsApp</a>@endif
            </div>
        </section>

        <section class="card p-5">
            <h3 class="font-bold text-ink">Charges</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt>{{ $booking->hall->name }}</dt><dd class="font-semibold text-ink">@inr($booking->hall_amount)</dd></div>
                @if ($booking->package)<div class="flex justify-between"><dt>{{ $booking->package->name }}</dt><dd class="font-semibold text-ink">@inr($booking->package_amount)</dd></div>@endif
                @if ($booking->discount > 0)<div class="flex justify-between text-emerald-700"><dt>Discount</dt><dd>−@inr($booking->discount)</dd></div>@endif
                <div class="flex justify-between"><dt>Tax</dt><dd class="font-semibold text-ink">@inr($booking->tax_amount)</dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-2 text-base"><dt class="font-bold text-ink">Total</dt><dd class="font-bold text-brand-700">@inr($booking->total)</dd></div>
            </dl>
        </section>

        <section class="card p-5 text-sm">
            <h3 class="font-bold text-ink">Details</h3>
            <dl class="mt-3 space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Venue</dt><dd class="text-right font-semibold text-ink">{{ $booking->venue->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Hall</dt><dd class="text-right font-semibold text-ink">{{ $booking->hall->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Source</dt><dd class="font-semibold text-ink">{{ \Illuminate\Support\Str::headline($booking->source) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-400">Created</dt><dd class="text-right">{{ $booking->created_at->format('d M Y') }}{{ $booking->creator ? ' by '.$booking->creator->name : '' }}</dd></div>
                @if ($booking->confirmed_at)<div class="flex justify-between gap-3"><dt class="text-slate-400">Confirmed</dt><dd class="text-right">{{ $booking->confirmed_at->format('d M Y') }}{{ $booking->confirmer ? ' by '.$booking->confirmer->name : '' }}</dd></div>@endif
                @if ($booking->cancellation_reason)<div class="flex justify-between gap-3"><dt class="text-slate-400">Cancelled</dt><dd class="text-right">{{ $booking->cancellation_reason }}</dd></div>@endif
            </dl>
            @if ($booking->customer_notes)<p class="mt-4 rounded-xl bg-accent-50 p-3 text-sm text-accent-900"><b>Requirements:</b> {{ $booking->customer_notes }}</p>@endif
            @if ($booking->internal_notes)<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm"><b>Internal:</b> {{ $booking->internal_notes }}</p>@endif
        </section>
    </aside>
</div>
@endsection
