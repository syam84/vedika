@extends('layouts.admin')
@section('title', $selectedVenue ? $selectedVenue->name : 'Dashboard')

@section('header')
    <div>
        <p class="eyebrow">{{ $selectedVenue ? 'Venue dashboard' : 'Organization dashboard' }}</p>
        <h1 class="mt-1 font-display text-3xl font-medium text-ink">
            {{ $selectedVenue?->name ?? 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.\Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ $selectedVenue ? $selectedVenue->city.' · '.$stats['halls'].' halls' : 'Consolidated view of '.$stats['venues'].' venues · '.now()->format('l, d F Y') }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ $selectedVenue ? route('admin.venues.calendar', $selectedVenue->id) : route('admin.calendar') }}" class="btn btn-ghost"><x-icon name="calendar" class="h-4 w-4"/>Calendar</a>
        <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4"/>New booking</a>
    </div>
@endsection

@section('content')
    @include('admin.partials.stats', ['single' => (bool) $selectedVenue])

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card p-5 xl:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-ink">Monthly booking trend</h2>
                    <p class="text-xs text-slate-400">Events by month (bars) and payments collected (line)</p>
                </div>
            </div>
            <div class="mt-4 h-72"><canvas id="trendChart"></canvas></div>
        </div>

        @if ($selectedVenue)
            <div class="card p-5">
                <h2 class="font-bold text-ink">Hall utilization</h2>
                <p class="text-xs text-slate-400">Booked hours, this month & next</p>
                <ul class="mt-5 space-y-4">
                    @foreach ($utilization as $row)
                        <li>
                            <div class="flex justify-between text-sm"><span class="font-semibold text-ink">{{ $row['hall']->name }}</span><span class="text-slate-500">{{ $row['percent'] }}% · {{ $row['hours'] }}h</span></div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ max(2, $row['percent']) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            <div class="card p-5">
                <h2 class="font-bold text-ink">Revenue by venue</h2>
                <p class="text-xs text-slate-400">Collected vs outstanding</p>
                <div class="mt-4 h-72"><canvas id="venueChart"></canvas></div>
            </div>
        @endif
    </div>

    @unless ($selectedVenue)
        <div class="card mt-6 overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-ink">Venue-wise performance</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/60"><tr><th class="th">Venue</th><th class="th text-right">Halls</th><th class="th text-right">Bookings</th><th class="th text-right">Confirmed</th><th class="th text-right">Collected</th><th class="th text-right">Outstanding</th><th class="th"></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($venueBreakdown as $row)
                            <tr class="hover:bg-brand-50/30">
                                <td class="td"><a href="{{ route('admin.venues.show', $row['venue']) }}" class="font-bold text-ink hover:text-brand-700">{{ $row['venue']->name }}</a><p class="text-xs text-slate-400">{{ $row['venue']->city }}</p></td>
                                <td class="td text-right">{{ $row['halls'] }}</td>
                                <td class="td text-right font-semibold text-ink">{{ $row['bookings'] }}</td>
                                <td class="td text-right">{{ $row['confirmed'] }}</td>
                                <td class="td text-right font-semibold text-emerald-700">@inr($row['revenue'])</td>
                                <td class="td text-right">@inr($row['outstanding'])</td>
                                <td class="td text-right">
                                    <form method="POST" action="{{ route('admin.switch-venue') }}">@csrf<input type="hidden" name="venue_id" value="{{ $row['venue']->id }}"><button class="btn btn-ghost btn-sm">Open</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endunless

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        @include('admin.partials.upcoming')

        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-ink">Needs a reply</h2>
                <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-bold text-brand-700">All enquiries</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($requests as $b)
                    <li><a href="{{ route('admin.bookings.show', $b) }}" class="flex items-center gap-3 px-5 py-3.5 hover:bg-brand-50/40">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-accent-100 text-accent-700"><x-icon name="bookings" class="h-4 w-4"/></span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold text-ink">{{ $b->customer->name }} requested {{ $b->hall->name }}</p><p class="text-xs text-slate-500">{{ $b->start_at->format('d M Y') }} · {{ $b->venue->name }} · {{ $b->created_at->diffForHumans() }}</p></div>
                        <span class="chip bg-accent-100 text-accent-800 ring-accent-200">Request</span>
                    </a></li>
                @endforeach
                @foreach ($enquiries as $e)
                    <li><a href="{{ route('admin.enquiries.show', $e) }}" class="flex items-center gap-3 px-5 py-3.5 hover:bg-brand-50/40">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="chat" class="h-4 w-4"/></span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold text-ink">{{ $e->name }} · {{ $e->guests ? $e->guests.' guests' : 'Enquiry' }}</p><p class="text-xs text-slate-500">{{ $e->venue->name }} · {{ $e->event_date?->format('d M Y') ?? 'Date open' }} · {{ $e->created_at->diffForHumans() }}</p></div>
                        <span class="chip {{ $e->status->badge() }}">{{ $e->status->label() }}</span>
                    </a></li>
                @endforeach
                @if ($requests->isEmpty() && $enquiries->isEmpty())
                    <li class="px-5 py-8 text-center text-sm text-slate-400">All caught up.</li>
                @endif
            </ul>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    Chart.defaults.font.family = 'Manrope, sans-serif';
    Chart.defaults.color = '#94a3b8';
    const inr = v => '₹' + Number(v).toLocaleString('en-IN');
    const trend = @json($trend);
    new Chart(document.getElementById('trendChart'), {
        data: {
            labels: trend.labels,
            datasets: [
                { type: 'bar', label: 'Events', data: trend.bookings, backgroundColor: '#bfe0fb', hoverBackgroundColor: '#4fb0f1', borderRadius: 8, yAxisID: 'y' },
                { type: 'line', label: 'Collected', data: trend.revenue, borderColor: '#f5bd0f', backgroundColor: '#f5bd0f', tension: .35, pointRadius: 3, yAxisID: 'y1' },
            ],
        },
        options: {
            maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: c => c.dataset.yAxisID === 'y1' ? ' Collected ' + inr(c.raw) : ' ' + c.raw + ' events' } } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: v => v >= 100000 ? '₹' + (v / 100000).toFixed(1) + 'L' : inr(v) } },
            },
        },
    });
    @unless ($selectedVenue)
    @php $venueChart = $venueBreakdown->map(fn ($r) => ['name' => $r['venue']->name, 'revenue' => round($r['revenue']), 'outstanding' => round($r['outstanding'])])->values(); @endphp
    const venues = @json($venueChart);
    new Chart(document.getElementById('venueChart'), {
        type: 'bar',
        data: {
            labels: venues.map(v => v.name.replace(/ (Wedding|Convention|Grand).*/, '')),
            datasets: [
                { label: 'Collected', data: venues.map(v => v.revenue), backgroundColor: '#2496e0', borderRadius: 6 },
                { label: 'Outstanding', data: venues.map(v => v.outstanding), backgroundColor: '#ffe06e', borderRadius: 6 },
            ],
        },
        options: {
            indexAxis: 'y', maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ' ' + inr(c.raw) } } },
            scales: { x: { stacked: true, grid: { color: '#f1f5f9' }, ticks: { callback: v => '₹' + (v / 100000).toFixed(0) + 'L' } }, y: { stacked: true, grid: { display: false } } },
        },
    });
    @endunless
</script>
@endpush
