@extends('layouts.admin')
@section('title', $venue->name)
@php $canEdit = auth()->user()->can('update', $venue); $canAdmin = auth()->user()->can('administer', $venue); @endphp

@section('header')
    <div>
        <div class="flex items-center gap-2"><span class="chip {{ $venue->isActive() ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">{{ ucfirst($venue->status) }}</span><a href="{{ route('venues.show', $venue) }}" target="_blank" class="inline-flex items-center gap-1 font-mono text-xs text-slate-400 hover:text-brand-700">/venues/{{ $venue->slug }} <x-icon name="external" class="h-3 w-3"/></a></div>
        <h1 class="mt-1.5 font-display text-3xl font-medium text-ink">{{ $venue->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $venue->address }}, {{ $venue->location() }} · {{ $venue->hours() }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.venues.calendar', $venue) }}" class="btn btn-ghost"><x-icon name="calendar" class="h-4 w-4"/>Venue calendar</a>
        @if ($canEdit)<a href="{{ route('admin.venues.edit', $venue) }}" class="btn btn-ghost">Edit venue</a>@endif
        @if ($canAdmin)<form method="POST" action="{{ route('admin.venues.toggle', $venue) }}">@csrf<button class="btn {{ $venue->isActive() ? 'btn-danger' : 'btn-primary' }}">{{ $venue->isActive() ? 'Deactivate' : 'Activate' }}</button></form>@endif
    </div>
@endsection

@section('content')
    @include('admin.partials.stats', ['single' => true])

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-ink">Halls</h2>
                    @can('create', [\App\Models\Hall::class, $venue])<a href="{{ route('admin.halls.create', $venue) }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4"/>Add hall</a>@endcan
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($venue->halls as $hall)
                        @php $util = $utilization->firstWhere('hall.id', $hall->id); @endphp
                        <div class="flex flex-wrap items-center gap-4 px-5 py-4">
                            <x-cover :image="$hall->images->first()?->url()" :seed="$hall->id + 2" class="h-14 w-20 shrink-0 rounded-xl"/>
                            <div class="min-w-[200px] flex-1">
                                <p class="font-bold text-ink">{{ $hall->name }} @unless ($hall->isActive())<span class="chip ml-1 bg-slate-100 text-slate-500 ring-slate-200">Inactive</span>@endunless</p>
                                <p class="text-xs text-slate-500">{{ $hall->space_type->label() }} · {{ $hall->capacityLabel() }} · {{ $hall->priceLabel() }} · {{ $hall->setup_minutes }}/{{ $hall->cleanup_minutes }} min buffers</p>
                            </div>
                            @if ($util)
                                <div class="w-36"><div class="flex justify-between text-[11px] text-slate-400"><span>Utilization</span><span>{{ $util['percent'] }}%</span></div><div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-500" style="width: {{ max(2, $util['percent']) }}%"></div></div></div>
                            @endif
                            @can('update', $hall)<a href="{{ route('admin.halls.edit', $hall) }}" class="btn btn-ghost btn-sm">Edit</a>@endcan
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-400">No halls yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Gallery</h2></div>
                <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4">
                    @forelse ($venue->images as $img)
                        <div class="group relative aspect-[4/3] overflow-hidden rounded-xl">
                            <img src="{{ $img->url() }}" class="h-full w-full object-cover" alt="">
                            @if ($canEdit)<form method="POST" action="{{ route('admin.venues.images.destroy', [$venue, $img]) }}" class="absolute right-2 top-2 hidden group-hover:block">@csrf @method('DELETE')<button class="rounded-lg bg-white/90 p-1.5 text-rose-600"><x-icon name="trash" class="h-4 w-4"/></button></form>@endif
                        </div>
                    @empty
                        <p class="col-span-full text-sm text-slate-400">No photos yet — the public site shows an illustrated placeholder.</p>
                    @endforelse
                </div>
                @if ($canEdit)
                    <form method="POST" action="{{ route('admin.venues.images.store', $venue) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3 border-t border-slate-100 bg-slate-50/50 p-5">
                        @csrf
                        <input type="file" name="images[]" multiple accept="image/*" class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                        <button class="btn btn-primary btn-sm"><x-icon name="photo" class="h-4 w-4"/>Upload</button>
                    </form>
                @endif
            </section>

            @include('admin.partials.upcoming')
        </div>

        <aside class="space-y-6">
            <section class="card">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Packages</h2></div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($venue->packages as $p)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 {{ $p->is_active ? '' : 'opacity-50' }}">
                            <div><p class="text-sm font-bold text-ink">{{ $p->name }}</p><p class="text-xs text-slate-500">{{ $p->priceLabel() }}</p></div>
                            @if ($canEdit)<form method="POST" action="{{ route('admin.packages.toggle', $p) }}">@csrf<button class="text-xs font-semibold text-brand-700">{{ $p->is_active ? 'Disable' : 'Enable' }}</button></form>@endif
                        </li>
                    @endforeach
                </ul>
                @if ($canEdit)
                    <form method="POST" action="{{ route('admin.venues.packages.store', $venue) }}" class="space-y-3 border-t border-slate-100 bg-slate-50/50 p-5" x-data="{ open: false }">
                        @csrf
                        <button type="button" class="text-sm font-semibold text-brand-700" @click="open = !open" x-show="!open">+ Add package</button>
                        <div x-show="open" x-cloak class="space-y-3">
                            <x-field name="name" label="Name" placeholder="Royal Sadya"/>
                            <div class="grid grid-cols-2 gap-3"><x-field name="price" type="number" label="Price"/><x-select name="price_type" label="Per" :options="['per_guest' => 'Guest', 'flat' => 'Flat']"/></div>
                            <x-field name="inclusions" label="Inclusions" hint="Comma separated"/>
                            <button class="btn btn-primary btn-sm w-full">Save package</button>
                        </div>
                    </form>
                @endif
            </section>

            <section class="card">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Blocked dates</h2></div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($venue->blockedDates as $d)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div><p class="text-sm font-bold text-ink">{{ $d->starts_at->format('d M') }}{{ $d->starts_at->isSameDay($d->ends_at) ? '' : ' – '.$d->ends_at->format('d M') }}</p><p class="text-xs text-slate-500">{{ $d->hall?->name ?? 'Whole venue' }}{{ $d->reason ? ' · '.$d->reason : '' }}</p></div>
                            @if ($canEdit)<form method="POST" action="{{ route('admin.blocked.destroy', $d) }}">@csrf @method('DELETE')<button class="text-slate-300 hover:text-rose-500"><x-icon name="x" class="h-4 w-4"/></button></form>@endif
                        </li>
                    @empty
                        <li class="px-5 py-4 text-sm text-slate-400">No upcoming blocks.</li>
                    @endforelse
                </ul>
                @if ($canEdit)
                    <form method="POST" action="{{ route('admin.venues.blocked.store', $venue) }}" class="space-y-3 border-t border-slate-100 bg-slate-50/50 p-5">
                        @csrf
                        <x-select name="hall_id" label="Hall" :options="$venue->halls->pluck('name', 'id')" placeholder="Whole venue"/>
                        <div class="grid grid-cols-2 gap-3"><x-field name="from" type="date" label="From"/><x-field name="to" type="date" label="To"/></div>
                        <x-field name="reason" label="Reason" placeholder="Maintenance"/>
                        <button class="btn btn-ghost btn-sm w-full">Block dates</button>
                    </form>
                @endif
            </section>

            <section class="card">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Venue team</h2><p class="text-xs text-slate-400">Organization admins can access every venue.</p></div>
                @if ($canAdmin)
                    <form method="POST" action="{{ route('admin.venues.staff', $venue) }}" class="space-y-2 p-5">
                        @csrf @method('PUT')
                        @foreach ($staffOptions as $s)
                            <label class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-slate-50">
                                <input type="checkbox" name="staff[]" value="{{ $s->id }}" @checked($venue->staff->contains('id', $s->id)) class="rounded border-slate-300 text-brand-600">
                                <span class="text-sm"><b class="text-ink">{{ $s->name }}</b> <span class="text-xs text-slate-400">{{ $s->role->label() }}</span></span>
                            </label>
                        @endforeach
                        <button class="btn btn-ghost btn-sm mt-2 w-full">Save assignments</button>
                    </form>
                @else
                    <ul class="space-y-2 p-5 text-sm">@foreach ($venue->staff as $s)<li><b class="text-ink">{{ $s->name }}</b> <span class="text-xs text-slate-400">{{ $s->role->label() }}</span></li>@endforeach</ul>
                @endif
            </section>
        </aside>
    </div>
@endsection
