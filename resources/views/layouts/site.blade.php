<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'Wedding venues in Kerala') · {{ config('app.name', 'Vedika') }}</title>
</head>
<body class="min-h-screen bg-[#fbfdff] font-sans text-slate-600 antialiased">
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-3.5 sm:px-6">
        <a href="{{ route('home') }}">@include('partials.logo')</a>
        <nav class="hidden items-center gap-8 whitespace-nowrap text-sm font-semibold text-slate-600 md:flex">
            <a href="{{ route('venues.index') }}" class="hover:text-brand-700 {{ request()->routeIs('venues.*', 'halls.*') ? 'text-brand-700' : '' }}">Find venues</a>
            <a href="{{ route('home') }}#how" class="hover:text-brand-700">How it works</a>
            <a href="{{ route('home') }}#owners" class="hover:text-brand-700">For venue owners</a>
        </nav>
        <div class="flex items-center gap-2">
            @auth
                @if (auth()->user()->isStaff())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">Dashboard</a>
                @else
                    <a href="{{ route('portal.bookings') }}" class="btn btn-ghost btn-sm">My bookings</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm text-slate-500 hover:text-ink">Log out</button></form>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm text-slate-600 hover:text-ink">Log in</a>
                <a href="{{ route('venues.index') }}" class="btn btn-accent btn-sm hidden sm:inline-flex">Check availability</a>
            @endauth
        </div>
    </div>
</header>

@include('partials.flash')

<main>@yield('content')</main>

<footer class="mt-24 border-t border-slate-200/70 bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-4">
        <div class="md:col-span-2">
            @include('partials.logo')
            <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-500">Discover wedding halls, lawns and resorts — see real availability and send a booking request in minutes.</p>
        </div>
        <div>
            <p class="text-sm font-bold text-ink">Explore</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="hover:text-brand-700" href="{{ route('venues.index') }}">All venues</a></li>
                <li><a class="hover:text-brand-700" href="{{ route('venues.index', ['type' => 'outdoor']) }}">Outdoor lawns</a></li>
                <li><a class="hover:text-brand-700" href="{{ route('venues.index', ['guests' => 1000]) }}">Large halls (1000+)</a></li>
            </ul>
        </div>
        <div>
            <p class="text-sm font-bold text-ink">Venue teams</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="hover:text-brand-700" href="{{ route('login') }}">Staff login</a></li>
                <li><a class="hover:text-brand-700" href="{{ route('register') }}">Create customer account</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-100 py-5 text-center text-xs text-slate-400">&copy; {{ now()->year }} {{ config('app.name', 'Vedika') }} · Demo build</div>
</footer>
@stack('scripts')
</body>
</html>
