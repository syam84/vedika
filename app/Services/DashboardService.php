<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Hall;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Consolidated (all accessible venues) or single-venue statistics. */
class DashboardService
{
    public function build(User $user, ?int $venueId = null): array
    {
        $venueIds = $venueId ? [$venueId] : $user->accessibleVenueIds();
        $orgId = $user->organization_id;

        $bookings = fn () => Booking::query()->where('organization_id', $orgId)->whereIn('venue_id', $venueIds);
        $payments = fn () => Payment::query()->where('organization_id', $orgId)->whereIn('venue_id', $venueIds);

        $billable = $bookings()
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
            ->with('payments:id,booking_id,amount,type')
            ->get(['id', 'venue_id', 'total', 'status']);

        $revenue = (float) $payments()->get(['amount', 'type'])->sum(fn (Payment $p) => $p->signedAmount());
        $outstanding = (float) $billable->sum(fn (Booking $b) => $b->balance());

        $stats = [
            'venues' => count($venueIds),
            'halls' => Hall::query()->whereIn('venue_id', $venueIds)->count(),
            'bookings' => $bookings()->where('status', '!=', BookingStatus::Cancelled->value)->count(),
            'requests' => $bookings()->whereIn('status', [BookingStatus::Requested->value, BookingStatus::Tentative->value])->count(),
            'pending_enquiries' => Enquiry::query()->where('organization_id', $orgId)->whereIn('venue_id', $venueIds)
                ->whereIn('status', [EnquiryStatus::New->value, EnquiryStatus::Contacted->value])->count(),
            'confirmed' => $bookings()->where('status', BookingStatus::Confirmed->value)->count(),
            'upcoming_count' => $bookings()->blocking()->where('start_at', '>=', now())->count(),
            'revenue' => $revenue,
            'outstanding' => $outstanding,
        ];

        return [
            'stats' => $stats,
            'upcoming' => $bookings()->blocking()->where('start_at', '>=', now())
                ->with(['hall:id,name', 'venue:id,name', 'customer:id,name,phone', 'eventType:id,name'])
                ->orderBy('start_at')->limit(8)->get(),
            'requests' => $bookings()->where('status', BookingStatus::Requested->value)
                ->with(['hall:id,name', 'venue:id,name', 'customer:id,name'])->latest()->limit(5)->get(),
            'enquiries' => Enquiry::query()->where('organization_id', $orgId)->whereIn('venue_id', $venueIds)
                ->whereIn('status', [EnquiryStatus::New->value, EnquiryStatus::Contacted->value])
                ->with('venue:id,name')->latest()->limit(5)->get(),
            'trend' => $this->monthlyTrend($bookings(), $payments()),
            'venueBreakdown' => $venueId ? collect() : $this->venueBreakdown($venueIds, $billable, $bookings(), $payments()),
            'utilization' => $venueId ? $this->hallUtilization($venueId) : collect(),
        ];
    }

    private function monthlyTrend($bookingQuery, $paymentQuery): array
    {
        $from = now()->startOfMonth()->subMonths(5);
        $to = now()->startOfMonth()->addMonths(7);
        $months = collect(range(0, 11))->map(fn ($i) => $from->copy()->addMonths($i));

        $byMonth = (clone $bookingQuery)->where('status', '!=', BookingStatus::Cancelled->value)
            ->whereBetween('event_date', [$from->toDateString(), $to->toDateString()])
            ->get(['event_date'])->groupBy(fn ($b) => $b->event_date->format('Y-m'))->map->count();

        $revenue = (clone $paymentQuery)->whereBetween('paid_at', [$from, $to])->get(['amount', 'type', 'paid_at'])
            ->groupBy(fn ($p) => $p->paid_at->format('Y-m'))->map(fn ($g) => $g->sum(fn ($p) => $p->signedAmount()));

        return [
            'labels' => $months->map(fn (Carbon $m) => $m->format('M y'))->all(),
            'bookings' => $months->map(fn (Carbon $m) => (int) ($byMonth[$m->format('Y-m')] ?? 0))->all(),
            'revenue' => $months->map(fn (Carbon $m) => round((float) ($revenue[$m->format('Y-m')] ?? 0)))->all(),
        ];
    }

    private function venueBreakdown(array $venueIds, Collection $billable, $bookingQuery, $paymentQuery): Collection
    {
        $counts = (clone $bookingQuery)->where('status', '!=', BookingStatus::Cancelled->value)
            ->selectRaw('venue_id, count(*) as c')->groupBy('venue_id')->pluck('c', 'venue_id');
        $confirmed = (clone $bookingQuery)->where('status', BookingStatus::Confirmed->value)
            ->selectRaw('venue_id, count(*) as c')->groupBy('venue_id')->pluck('c', 'venue_id');
        $revenue = (clone $paymentQuery)->get(['venue_id', 'amount', 'type'])->groupBy('venue_id')
            ->map(fn ($g) => $g->sum(fn ($p) => $p->signedAmount()));
        $outstanding = $billable->groupBy('venue_id')->map(fn ($g) => $g->sum(fn ($b) => $b->balance()));

        return Venue::query()->whereIn('id', $venueIds)->withCount('halls')->orderBy('name')->get()
            ->map(fn (Venue $v) => [
                'venue' => $v,
                'halls' => $v->halls_count,
                'bookings' => (int) ($counts[$v->id] ?? 0),
                'confirmed' => (int) ($confirmed[$v->id] ?? 0),
                'revenue' => (float) ($revenue[$v->id] ?? 0),
                'outstanding' => (float) ($outstanding[$v->id] ?? 0),
            ]);
    }

    /** Booked hours ÷ open hours, this month and next. */
    private function hallUtilization(int $venueId): Collection
    {
        $from = now()->startOfMonth();
        $to = now()->addMonth()->endOfMonth();
        $days = (int) round(abs($from->diffInDays($to))) + 1;

        return Hall::query()->where('venue_id', $venueId)->orderByDesc('max_capacity')->get()
            ->map(function (Hall $hall) use ($from, $to, $days) {
                $open = data_get($hall->operating_hours, 'open', '08:00');
                $close = data_get($hall->operating_hours, 'close', '23:00');
                $hoursPerDay = max(1, (strtotime($close) - strtotime($open)) / 3600);

                $minutes = Booking::query()->where('hall_id', $hall->id)->blocking()
                    ->where('start_at', '<', $to)->where('end_at', '>', $from)->get(['start_at', 'end_at'])
                    ->sum(fn ($b) => abs($b->start_at->max($from)->diffInMinutes($b->end_at->min($to))));

                return [
                    'hall' => $hall,
                    'hours' => round($minutes / 60),
                    'percent' => min(100, (int) round(($minutes / 60) / ($days * $hoursPerDay) * 100)),
                ];
            });
    }
}
