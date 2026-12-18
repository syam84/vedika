@extends('layouts.admin')
@section('title', $venue ? $venue->name.' calendar' : 'Calendar')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<style>
    .fc { --fc-border-color: #eef2f7; --fc-today-bg-color: #fffbeb; --fc-button-bg-color: #fff; --fc-button-border-color: #e2e8f0; --fc-button-text-color: #334155;
          --fc-button-hover-bg-color: #f1f8ff; --fc-button-hover-border-color: #bfe0fb; --fc-button-active-bg-color: #e2f0fd; --fc-button-active-border-color: #8ccbf8; --fc-event-border-color: transparent; font-size: 13px; }
    .fc .fc-toolbar-title { font-family: Fraunces, serif; font-weight: 500; color: #0f2a3f; font-size: 1.5rem; }
    .fc .fc-button { border-radius: .7rem; font-weight: 600; padding: .4rem .8rem; box-shadow: none !important; text-transform: capitalize; }
    .fc .fc-button-primary:not(:disabled).fc-button-active, .fc .fc-button-primary:not(:disabled):active { color: #12609b; }
    .fc .fc-col-header-cell-cushion { color: #94a3b8; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; padding: 8px 0; }
    .fc .fc-daygrid-day-number { color: #475569; font-weight: 600; }
    .fc-event { border-radius: 6px; padding: 1px 4px; font-weight: 600; cursor: pointer; }
    .fc-daygrid-dot-event .fc-event-title { font-weight: 600; }
</style>
@endpush

@section('header')
    <div>
        <p class="eyebrow">{{ $venue ? 'Venue calendar' : 'Central calendar' }}</p>
        <h1 class="mt-1 font-display text-3xl font-medium text-ink">{{ $venue?->name ?? 'All venues' }}</h1>
    </div>
    @if ($venue)<a href="{{ route('admin.calendar') }}" class="btn btn-ghost">Central calendar</a>@endif
@endsection

@section('content')
<div class="card p-5" x-data="calendarPage()" x-init="mount()">
    <div class="flex flex-wrap items-end gap-3 border-b border-slate-100 pb-5">
        @unless ($venue)
            <div class="w-56">
                <label class="label">Venue</label>
                <select class="input" x-model="venueId" @change="hallId=''; refresh()">
                    <option value="">All venues</option>
                    @foreach ($accessibleVenues as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                </select>
            </div>
        @endunless
        <div class="w-52">
            <label class="label">Hall</label>
            <select class="input" x-model="hallId" @change="refresh()">
                <option value="">All halls</option>
                <template x-for="h in visibleHalls" :key="h.id"><option :value="h.id" x-text="h.name"></option></template>
            </select>
        </div>
        <div class="w-48">
            <label class="label">Status</label>
            <select class="input" x-model="status" @change="refresh()">
                <option value="">All active</option>
                @foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="w-44">
            <label class="label">Jump to date</label>
            <input type="date" class="input" @change="cal.gotoDate($event.target.value)">
        </div>
        <div class="ml-auto flex flex-wrap gap-3 text-xs font-semibold">
            @foreach (\App\Enums\BookingStatus::cases() as $s)
                @continue($s === \App\Enums\BookingStatus::Cancelled)
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $s->color() }}"></span>{{ $s->label() }}</span>
            @endforeach
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>Blocked</span>
        </div>
    </div>
    <div id="calendar" class="mt-5"></div>
</div>
@endsection

@push('scripts')
<script>
    function calendarPage() {
        const halls = @json($halls);
        return {
            cal: null, venueId: @js($venue?->id ? (string) $venue->id : ($selectedVenue ? (string) $selectedVenue->id : '')), hallId: '', status: '',
            get visibleHalls() { return this.venueId ? halls.filter(h => String(h.venue_id) === String(this.venueId)) : halls; },
            mount() {
                this.cal = new FullCalendar.Calendar(document.getElementById('calendar'), {
                    initialView: 'dayGridMonth', height: 'auto', firstDay: 1, dayMaxEvents: 4, nowIndicator: true,
                    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth' },
                    buttonText: { today: 'Today', month: 'Month', week: 'Week', day: 'Day', list: 'List' },
                    slotMinTime: '06:00:00', slotMaxTime: '24:00:00', eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
                    events: (info, success, failure) => {
                        const params = new URLSearchParams({ start: info.startStr, end: info.endStr });
                        if (this.venueId) params.set('venue_id', this.venueId);
                        if (this.hallId) params.set('hall_id', this.hallId);
                        if (this.status) params.set('status', this.status);
                        fetch(@js(route('admin.calendar.events')) + '?' + params, { headers: { Accept: 'application/json' } })
                            .then(r => r.json()).then(success).catch(failure);
                    },
                    eventDidMount: (arg) => {
                        const p = arg.event.extendedProps;
                        if (p.reference) arg.el.title = `${p.reference} · ${p.status}\n${p.venue}\n${p.event ?? ''} · ${p.guests} guests`;
                    },
                    dateClick: (arg) => { window.location = @js(route('admin.bookings.create')) + '?date=' + arg.dateStr.substring(0, 10); },
                });
                this.cal.render();
            },
            refresh() { this.cal.refetchEvents(); },
        };
    }
</script>
@endpush
