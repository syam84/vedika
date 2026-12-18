@extends('layouts.site')
@section('title', 'Create account')

@section('content')
<section class="mx-auto max-w-md px-4 py-14">
    <div class="card p-8">
        <h1 class="font-display text-3xl font-medium text-ink">Create your account</h1>
        <p class="mt-1 text-sm text-slate-500">Track your booking requests and payments in one place.</p>
        <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4">
            @csrf
            <x-field name="name" label="Full name" required/>
            <x-field name="email" type="email" label="Email" required/>
            <x-field name="phone" label="Phone"/>
            <x-field name="password" type="password" label="Password" required/>
            <x-field name="password_confirmation" type="password" label="Confirm password" required/>
            <button class="btn btn-primary w-full">Create account</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">Already registered? <a href="{{ route('login') }}" class="font-semibold text-brand-700">Log in</a></p>
    </div>
</section>
@endsection
