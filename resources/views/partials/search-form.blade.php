{{-- Venue discovery search: location · date · guests · type --}}
@php $f = $filters ?? []; @endphp
<form method="GET" action="{{ route('venues.index') }}" class="{{ $class ?? '' }}">
    <div class="grid gap-3 rounded-[22px] border border-white/80 bg-white/95 p-3 shadow-soft ring-1 ring-slate-200/60 backdrop-blur md:grid-cols-[1.3fr_1fr_.8fr_.9fr_auto] md:gap-0 md:divide-x md:divide-slate-100 md:p-2">
        <label class="flex items-center gap-3 rounded-2xl px-3 py-2 md:rounded-none">
            <x-icon name="pin" class="h-5 w-5 shrink-0 text-brand-500"/>
            <span class="w-full">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Location</span>
                <input name="location" list="city-list" value="{{ $f['location'] ?? '' }}" placeholder="Kozhikode, Kochi…" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-ink placeholder:font-medium placeholder:text-slate-400 focus:ring-0">
                <datalist id="city-list">@foreach ($cities ?? [] as $c)<option value="{{ $c }}">@endforeach</datalist>
            </span>
        </label>
        <label class="flex items-center gap-3 px-3 py-2">
            <x-icon name="calendar" class="h-5 w-5 shrink-0 text-brand-500"/>
            <span class="w-full">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Event date</span>
                <input type="date" name="date" min="{{ now()->toDateString() }}" value="{{ $f['date'] ?? '' }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-ink focus:ring-0">
            </span>
        </label>
        <label class="flex items-center gap-3 px-3 py-2">
            <x-icon name="users" class="h-5 w-5 shrink-0 text-brand-500"/>
            <span class="w-full">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Guests</span>
                <input type="number" name="guests" min="1" step="10" placeholder="500" value="{{ $f['guests'] ?? '' }}" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-ink placeholder:font-medium placeholder:text-slate-400 focus:ring-0">
            </span>
        </label>
        <label class="flex items-center gap-3 px-3 py-2">
            <x-icon name="sun" class="h-5 w-5 shrink-0 text-brand-500"/>
            <span class="w-full">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Venue type</span>
                <select name="type" class="w-full border-0 bg-transparent p-0 pr-6 text-sm font-semibold text-ink focus:ring-0">
                    <option value="">Any</option>
                    @foreach (\App\Enums\SpaceType::options() as $value => $label)
                        <option value="{{ $value }}" @selected(($f['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </span>
        </label>
        <div class="p-1 md:pl-2">
            <button class="btn btn-accent h-full w-full rounded-2xl px-6 py-3.5 text-[15px]"><x-icon name="search" class="h-5 w-5"/>Search</button>
        </div>
    </div>
</form>
