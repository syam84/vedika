@extends('layouts.admin')
@php $editing = $member->exists; $assigned = old('venues', $member->venues->pluck('id')->all()); @endphp
@section('title', $editing ? 'Edit '.$member->name : 'Add member')

@section('header')
    <div><p class="eyebrow">Team</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">{{ $editing ? $member->name : 'Add a team member' }}</h1></div>
@endsection

@section('content')
<form method="POST" action="{{ $editing ? route('admin.users.update', $member) : route('admin.users.store') }}" class="card max-w-3xl p-6" x-data="{ role: @js(old('role', $member->role?->value)) }">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        <x-field name="name" label="Name" required :value="$member->name"/>
        <x-field name="email" type="email" label="Email" required :value="$member->email"/>
        <x-field name="phone" label="Phone" :value="$member->phone"/>
        <div>
            <label class="label">Role</label>
            <select name="role" class="input" x-model="role" @disabled($member->is(auth()->user()))>@foreach (\App\Enums\UserRole::staffOptions() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            @if ($member->is(auth()->user()))<input type="hidden" name="role" value="{{ $member->role->value }}">@endif
        </div>
        <x-field name="password" type="password" :label="$editing ? 'New password (optional)' : 'Password'" :required="! $editing"/>
        <label class="flex items-center gap-2 self-end pb-3 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $member->is_active ?? true)) class="rounded border-slate-300 text-brand-600"> Active</label>
    </div>
    <div class="mt-6" x-show="role !== 'org_admin'">
        <p class="label">Venue access</p>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($venues as $v)
                <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm hover:border-brand-200">
                    <input type="checkbox" name="venues[]" value="{{ $v->id }}" @checked(in_array($v->id, $assigned)) class="rounded border-slate-300 text-brand-600"><b class="text-ink">{{ $v->name }}</b> <span class="text-xs text-slate-400">{{ $v->city }}</span>
                </label>
            @endforeach
        </div>
    </div>
    <p class="mt-6 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800" x-show="role === 'org_admin'" x-cloak>Organization admins automatically have access to every venue.</p>
    <div class="mt-6 flex justify-end gap-2"><a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Cancel</a><button class="btn btn-primary">Save</button></div>
</form>
@endsection
