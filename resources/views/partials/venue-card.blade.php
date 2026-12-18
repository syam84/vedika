<a href="{{ route('venues.show', $venue) }}" class="group card block overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
    <x-cover :image="$venue->coverUrl()" :seed="$venue->id" :title="$venue->name" class="aspect-[16/10]">
        <span class="absolute left-3 top-3 chip bg-white/90 text-ink ring-white/60 backdrop-blur"><x-icon name="pin" class="h-3.5 w-3.5 text-brand-600"/>{{ $venue->city }}</span>
    </x-cover>
    <div class="p-5">
        <h3 class="font-display text-lg font-semibold text-ink group-hover:text-brand-700">{{ $venue->name }}</h3>
        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $venue->description }}</p>
        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 text-sm">
            <span class="text-slate-500"><span class="font-bold text-ink">{{ $venue->halls_count }}</span> halls · up to <span class="font-bold text-ink">@num($venue->halls_max_max_capacity)</span></span>
            <span class="text-slate-500">from <span class="font-bold text-brand-700">@inr($venue->halls_min_base_price)</span></span>
        </div>
    </div>
</a>
