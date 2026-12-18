@extends('layouts.admin')
@section('title', 'Team')

@section('header')
    <div><p class="eyebrow">{{ $currentOrganization->name }}</p><h1 class="mt-1 font-display text-3xl font-medium text-ink">Team & permissions</h1></div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>Add member</a>
@endsection

@section('content')
<div class="card overflow-hidden">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50/60"><tr><th class="th">Member</th><th class="th">Role</th><th class="th">Venue access</th><th class="th">Status</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($users as $m)
                <tr>
                    <td class="td"><div class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-accent-100 text-xs font-bold text-ink">{{ $m->initials() }}</span><div><p class="font-bold text-ink">{{ $m->name }}</p><p class="text-xs text-slate-400">{{ $m->email }}</p></div></div></td>
                    <td class="td"><span class="chip {{ $m->isOrgAdmin() ? 'bg-brand-100 text-brand-800 ring-brand-200' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">{{ $m->role->label() }}</span></td>
                    <td class="td text-sm">{{ $m->isOrgAdmin() ? 'All venues' : ($m->venues->pluck('name')->implode(', ') ?: 'None assigned') }}</td>
                    <td class="td">{{ $m->is_active ? 'Active' : 'Disabled' }}</td>
                    <td class="td text-right"><a href="{{ route('admin.users.edit', $m) }}" class="btn btn-ghost btn-sm">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-6 grid gap-4 md:grid-cols-4">
    @foreach ([
        ['Organization admin', 'Every venue, all bookings, users, settings, consolidated reports.'],
        ['Venue manager', 'Assigned venues: halls, bookings, payments, customers, venue reports.'],
        ['Booking staff', 'Assigned venues: enquiries, create & confirm bookings, update details.'],
        ['Receptionist', 'Assigned venues: enquiries, view bookings & availability, tentative holds.'],
    ] as [$role, $text])
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-sm font-bold text-ink">{{ $role }}</p><p class="mt-1 text-xs text-slate-500">{{ $text }}</p></div>
    @endforeach
</div>
@endsection
