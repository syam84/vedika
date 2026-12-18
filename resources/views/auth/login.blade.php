@extends('layouts.site')
@section('title', 'Log in')

@section('content')
<section class="mx-auto grid max-w-5xl gap-8 px-4 py-14 sm:px-6 md:grid-cols-[1fr_1.1fr]">
    <div class="card p-8">
        <h1 class="font-display text-3xl font-medium text-ink">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Venue staff and customers use the same login.</p>
        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4" x-data>
            @csrf
            <x-field name="email" type="email" label="Email" required autofocus x-ref="email"/>
            <x-field name="password" type="password" label="Password" required x-ref="password"/>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-200"> Remember me</label>
            <button class="btn btn-primary w-full">Log in</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700">Create a customer account</a></p>
    </div>

    {{-- Demo accounts (seeded). Remove before going live. --}}
    <div class="rounded-3xl bg-gradient-to-br from-brand-50 to-accent-50 p-8">
        <p class="eyebrow">Demo accounts</p>
        <h2 class="mt-2 font-display text-2xl font-medium text-ink">Try each role</h2>
        <p class="mt-1 text-sm text-slate-500">Password for all: <code class="rounded bg-white px-1.5 py-0.5 font-bold text-ink">password</code> — click to fill.</p>
        <ul class="mt-6 space-y-2">
            @foreach ([
                ['admin@malabar.test', 'Organization admin', 'Malabar Celebrations · all 4 venues'],
                ['manager.kozhikode@malabar.test', 'Venue manager', 'Kozhikode Wedding Centre + Calicut Beach'],
                ['manager.kochi@malabar.test', 'Venue manager', 'Kochi Grand Wedding Hall'],
                ['staff@malabar.test', 'Booking staff', 'Kozhikode Wedding Centre'],
                ['reception@malabar.test', 'Receptionist', 'Kochi Grand Wedding Hall'],
                ['admin@travancore.test', 'Organization admin', 'Travancore Events · separate company'],
                ['customer@example.test', 'Customer', 'Customer portal'],
            ] as [$email, $role, $scope])
                <li>
                    <button type="button" class="flex w-full items-center justify-between gap-3 rounded-2xl bg-white/80 px-4 py-3 text-left ring-1 ring-white transition hover:ring-brand-200"
                            onclick="document.getElementById('email').value='{{ $email }}';document.getElementById('password').value='password';">
                        <span><span class="block text-sm font-bold text-ink">{{ $role }}</span><span class="text-xs text-slate-500">{{ $scope }}</span></span>
                        <span class="font-mono text-[11px] text-slate-400">{{ $email }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
