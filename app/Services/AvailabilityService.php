<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflictException;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Hall;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Availability is always evaluated per hall.
 * A booking in Hall A1 never blocks Hall A2, and Venue A never blocks Venue B,
 * because every check is keyed on hall_id (plus venue-wide blocked dates).
 */
class AvailabilityService
{
    /** Widen a slot by the hall's setup and cleanup buffers. */
    public function blockingWindow(Hall $hall, Carbon $start, Carbon $end): array
    {
        return [
            $start->copy()->subMinutes($hall->setup_minutes),
            $end->copy()->addMinutes($hall->cleanup_minutes),
        ];
    }

    /** Bookings whose buffered window overlaps the buffered window of [start, end). */
    public function conflictingBookings(Hall $hall, Carbon $start, Carbon $end, ?int $ignoreBookingId = null): Collection
    {
        [$blockStart, $blockEnd] = $this->blockingWindow($hall, $start, $end);

        return Booking::withoutGlobalScopes()
            ->where('hall_id', $hall->id)
            ->blocking()
            ->where('block_start_at', '<', $blockEnd)
            ->where('block_end_at', '>', $blockStart)
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->get();
    }

    /** Blocked periods for this hall or for its whole venue. */
    public function blockedPeriods(Hall $hall, Carbon $start, Carbon $end): Collection
    {
        return BlockedDate::withoutGlobalScopes()
            ->where('venue_id', $hall->venue_id)
            ->where(fn ($q) => $q->whereNull('hall_id')->orWhere('hall_id', $hall->id))
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->get();
    }

    public function isAvailable(Hall $hall, Carbon $start, Carbon $end, ?int $ignoreBookingId = null): bool
    {
        return $this->blockedPeriods($hall, $start, $end)->isEmpty()
            && $this->conflictingBookings($hall, $start, $end, $ignoreBookingId)->isEmpty();
    }

    public function assertAvailable(Hall $hall, Carbon $start, Carbon $end, ?int $ignoreBookingId = null): void
    {
        if ($block = $this->blockedPeriods($hall, $start, $end)->first()) {
            throw new BookingConflictException('This hall is blocked for that time'.($block->reason ? " ({$block->reason})" : '').'.');
        }

        if ($conflict = $this->conflictingBookings($hall, $start, $end, $ignoreBookingId)->first()) {
            throw new BookingConflictException(sprintf(
                '%s is already %s from %s to %s (incl. setup/cleanup). Booking %s.',
                $hall->name,
                strtolower($conflict->status->label()),
                $conflict->block_start_at->format('d M g:i A'),
                $conflict->block_end_at->format('g:i A'),
                $conflict->reference
            ));
        }
    }

    /**
     * Status of each session of a hall on a date: free | booked | pending | blocked | past.
     *
     * @return array<int,array<string,mixed>>
     */
    public function sessionsFor(Hall $hall, Carbon|string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();

        $bookings = Booking::withoutGlobalScopes()
            ->where('hall_id', $hall->id)
            ->whereIn('status', [BookingStatus::Requested->value, BookingStatus::Tentative->value, BookingStatus::Confirmed->value])
            ->where('block_start_at', '<', $day->copy()->addDays(2))
            ->where('block_end_at', '>', $day->copy()->subDay())
            ->get();

        $blocks = $this->blockedPeriods($hall, $day->copy()->subDay(), $day->copy()->addDays(2));

        return collect($hall->sessions())->map(function (array $session) use ($hall, $day, $bookings, $blocks) {
            $start = $day->copy()->setTimeFromTimeString($session['start']);
            $end = $day->copy()->setTimeFromTimeString($session['end']);
            [$blockStart, $blockEnd] = $this->blockingWindow($hall, $start, $end);

            $overlaps = fn (Booking $b) => $b->block_start_at->lt($blockEnd) && $b->block_end_at->gt($blockStart);

            $status = 'free';
            if ($end->isPast()) {
                $status = 'past';
            } elseif ($blocks->contains(fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($start))) {
                $status = 'blocked';
            } elseif ($bookings->filter(fn (Booking $b) => $b->isBlocking())->contains($overlaps)) {
                $status = 'booked';
            } elseif ($bookings->where('status', BookingStatus::Requested)->contains($overlaps)) {
                $status = 'pending'; // still requestable; staff confirm first-come
            }

            return $session + [
                'status' => $status,
                'available' => in_array($status, ['free', 'pending'], true),
                'time' => $start->format('g:i A').' – '.$end->format('g:i A'),
            ];
        })->all();
    }

    /** available | partial | booked */
    public function dayStatus(array $sessions): string
    {
        $parts = collect($sessions)->reject(fn ($s) => $s['key'] === 'full_day');
        $free = $parts->where('available', true)->count();

        return $free === 0 ? 'booked' : ($free === $parts->count() ? 'available' : 'partial');
    }
}
