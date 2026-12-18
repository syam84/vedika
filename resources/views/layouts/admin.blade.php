<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'Dashboard') · {{ config('app.name', 'Vedika') }} Admin</title>
    @stack('head')
</head>
@php
    $u = auth()->user();
    $nav = [
        ['admin.dashboard', 'Dashboard', 'home', 'admin.dashboard'],
        ['admin.calendar', 'Calendar', 'calendar', 'admin.calendar*'],
        ['admin.bookings.index', 'Bookings', 'bookings', 'admin.bookings.*'],
        ['admin.enquiries.index', 'Enquiries', 'inbox', 'admin.enquiries.*'],
        ['admin.customers.index', 'Customers', 'customer', 'admin.customers.*'],
        ['admin.venues.index', 'Venues & halls', 'building', 'admin.venues.*|admin.halls.*'],
    ];
    if ($u->isOrgAdmin()) {
        $nav[] = ['admin.users.index', 'Team', 'users', 'admin.users.*'];
        $nav[] = ['admin.organization.edit', 'Organization', 'settings', 'admin.organization.*'];
    }
@endphp
<body class="min-h-screen bg-[#f7fbff] font-sans text-slate-600 antialiased" x-data="{ nav: false }">
<aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full border-r border-slate-200/70 bg-white transition lg:translate-x-0" :class="nav && 'translate-x-0 shadow-xl'">
    <div class="flex h-16 items-center border-b border-slate-100 px-5">
        <a href="{{ route('admin.dashboard') }}">@include('partials.logo')</a>
    </div>
    <div class="px-4 pt-5">
        <p class="truncate px-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $currentOrganization->name }}</p>
    </div>
    <nav class="mt-2 space-y-0.5 px-3">
        @foreach ($nav as [$route, $label, $icon, $pattern])
            @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active ? 'bg-brand-50 text-brand-700' : 'text-slate-500 hover:bg-slate-50 hover:text-ink' }}">
                <x-icon :name="$icon" class="h-5 w-5 {{ $active ? 'text-brand-600' : 'text-slate-400' }}"/>{{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="absolute inset-x-0 bottom-0 border-t border-slate-100 p-4">
        <div class="rounded-2xl bg-gradient-to-br from-brand-50 to-accent-50 p-4">
            <p class="text-xs font-bold text-ink">Public website</p>
            <p class="mt-1 text-xs text-slate-500">See your venues the way couples do.</p>
            <a href="{{ route('home') }}" target="_blank" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-brand-700">Open site <x-icon name="external" class="h-3.5 w-3.5"/></a>
        </div>
    </div>
</aside>
<div class="fixed inset-0 z-30 bg-ink/20 lg:hidden" x-show="nav" x-cloak @click="nav=false"></div>

<div class="lg:pl-64">
    <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-white/85 px-4 backdrop-blur sm:px-6">
        <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="nav=true"><x-icon name="menu"/></button>

        {{-- Venue selector: consolidated vs single venue. Validated server-side. --}}
        <form method="POST" action="{{ route('admin.switch-venue') }}" class="flex items-center">
            @csrf
            <label class="sr-only" for="venue-switch">Venue</label>
            <div class="relative">
                <x-icon name="building" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-brand-500"/>
                <select id="venue-switch" name="venue_id" onchange="this.form.submit()"
                        class="rounded-xl border-slate-200 bg-brand-50/50 py-2 pl-9 pr-9 text-sm font-semibold text-ink focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                    @if ($u->isOrgAdmin() || $accessibleVenues->count() > 1)
                        <option value="">All venues ({{ $accessibleVenues->count() }})</option>
                    @endif
                    @foreach ($accessibleVenues as $v)
                        <option value="{{ $v->id }}" @selected($selectedVenue?->id === $v->id)>{{ $v->name }}{{ $v->status !== 'active' ? ' (inactive)' : '' }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="ml-auto flex items-center gap-2 sm:gap-3">
            <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary btn-sm hidden sm:inline-flex"><x-icon name="plus" class="h-4 w-4"/>New booking</a>
            <a href="{{ route('admin.enquiries.create') }}" class="btn btn-ghost btn-sm hidden md:inline-flex">Log enquiry</a>
            <div class="flex items-center gap-2.5 border-l border-slate-200 pl-3">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-accent-200 text-xs font-bold text-ink">{{ $u->initials() }}</span>
                <div class="hidden leading-tight sm:block">
                    <p class="text-sm font-bold text-ink">{{ $u->name }}</p>
                    <p class="text-[11px] text-slate-400">{{ $u->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-ink" title="Log out"><x-icon name="logout" class="h-5 w-5"/></button>
                </form>
            </div>
        </div>
    </header>

    @include('partials.flash')

    <main class="mx-auto max-w-7xl px-4 py-7 sm:px-6">
        @hasSection('header')
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">@yield('header')</div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
