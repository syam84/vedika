<div class="card">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <h2 class="font-bold text-ink">Upcoming events</h2>
        <a href="{{ route('admin.bookings.index') }}" class="text-xs font-bold text-brand-700">All bookings</a>
    </div>
    <ul class="divide-y divide-slate-100">
        @forelse ($upcoming as $b)
            <li>
                <a href="{{ route('admin.bookings.show', $b) }}" class="flex items-center gap-4 px-5 py-3.5 hover:bg-brand-50/40">
                    <div class="w-12 shrink-0 rounded-xl bg-brand-50 py-1.5 text-center">
                        <p class="text-[10px] font-bold uppercase text-brand-600">{{ $b->start_at->format('M') }}</p>
                        <p class="font-display text-lg font-semibold leading-none text-ink">{{ $b->start_at->format('d') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-ink">{{ $b->customer->name }} <span class="font-medium text-slate-400">· {{ $b->eventType?->name }}</span></p>
                        <p class="truncate text-xs text-slate-500">{{ $b->hall->name }} · {{ $b->venue->name }} · {{ $b->timeRange() }}</p>
                    </div>
                    <x-status :status="$b->status"/>
                </a>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-slate-400">Nothing scheduled.</li>
        @endforelse
    </ul>
</div>
