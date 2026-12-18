@extends('layouts.admin')
@section('title', 'Organization')

@section('header')
    <div><p class="eyebrow">Settings</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Organization</h1></div>
@endsection

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <form method="POST" action="{{ route('admin.organization.update') }}" enctype="multipart/form-data" class="card p-6">
        @csrf @method('PUT')
        <div class="flex items-center gap-4">
            @if ($organization->logoUrl())<img src="{{ $organization->logoUrl() }}" class="h-14 w-14 rounded-xl object-cover" alt="">@else<span class="grid h-14 w-14 place-items-center rounded-xl bg-brand-50 font-display text-xl text-brand-700">{{ mb_substr($organization->name, 0, 1) }}</span>@endif
            <input type="file" name="logo" accept="image/*" class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <x-field name="name" label="Company name" required :value="$organization->name"/>
            <x-field name="registration_number" label="Business registration no." :value="$organization->registration_number"/>
            <x-field name="email" type="email" label="Email" :value="$organization->email"/>
            <x-field name="phone" label="Phone" :value="$organization->phone"/>
            <x-field name="website" label="Website" :value="$organization->website"/>
            <x-field name="tax_rate" type="number" step="0.01" label="Tax rate (GST %)" :value="$organization->taxRate()"/>
            <x-textarea name="address" label="Registered address" :value="$organization->address" wrap="md:col-span-2"/>
        </div>
        <div class="mt-6 flex items-center justify-between">
            <p class="text-xs text-slate-400">Status: <b>{{ ucfirst($organization->status) }}</b> · Tenant ID {{ $organization->id }}</p>
            <button class="btn btn-primary">Save settings</button>
        </div>
    </form>

    <section class="card self-start">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Event types</h2></div>
        <ul class="divide-y divide-slate-100">
            @foreach ($eventTypes as $t)
                <li class="flex items-center justify-between px-5 py-2.5 text-sm {{ $t->is_active ? '' : 'opacity-50' }}"><span class="font-semibold text-ink">{{ $t->name }}</span>
                    <form method="POST" action="{{ route('admin.event-types.toggle', $t) }}">@csrf<button class="text-xs font-semibold text-brand-700">{{ $t->is_active ? 'Disable' : 'Enable' }}</button></form></li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.event-types.store') }}" class="flex gap-2 border-t border-slate-100 p-5">@csrf<input name="name" placeholder="New event type" class="input"><button class="btn btn-ghost">Add</button></form>
    </section>
</div>
@endsection
