<?php

namespace App\Services;

use App\Models\Hall;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/** A resolved start/end for a hall on a date, from a named session or a custom time range. */
final class BookingSlot
{
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly string $session,
    ) {
    }

    public static function resolve(Hall $hall, string $date, ?string $session, ?string $startTime = null, ?string $endTime = null): self
    {
        $day = Carbon::parse($date)->startOfDay();

        if ($session && $session !== 'custom') {
            $definition = $hall->session($session);
            if (! $definition) {
                throw ValidationException::withMessages(['session' => 'Please choose a valid session for this hall.']);
            }
            [$from, $to] = [$definition['start'], $definition['end']];
        } else {
            if (! $startTime || ! $endTime) {
                throw ValidationException::withMessages(['start_time' => 'Start and end time are required for a custom slot.']);
            }
            [$from, $to, $session] = [$startTime, $endTime, 'custom'];
        }

        $start = $day->copy()->setTimeFromTimeString($from);
        $end = $day->copy()->setTimeFromTimeString($to);

        if ($end->lte($start)) {
            throw ValidationException::withMessages(['end_time' => 'End time must be after the start time.']);
        }

        return new self($start, $end, $session);
    }

    public function hours(): float
    {
        return round(abs($this->start->diffInMinutes($this->end)) / 60, 2);
    }
}
