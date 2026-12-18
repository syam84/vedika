<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Communication;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\Package;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Throwable;

/**
 * All writes that occupy a hall go through here.
 *
 * Conflict prevention:
 *  1. Open a transaction.
 *  2. SELECT … FOR UPDATE on the hall row — concurrent writers for the SAME hall
 *     queue up behind each other; other halls are untouched.
 *  3. Re-check overlaps (with setup/cleanup buffers) inside the lock.
 *  4. Write, commit, then notify.
 */
class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PricingService $pricing,
    ) {
    }

    public function create(Hall $hall, Customer $customer, BookingSlot $slot, array $attributes, BookingStatus $status, ?User $actor = null): Booking
    {
        if ((int) $customer->organization_id !== (int) $hall->organization_id) {
            throw new LogicException('Customer and hall belong to different organizations.');
        }

        $booking = DB::transaction(function () use ($hall, $customer, $slot, $attributes, $status, $actor) {
            $hall = Hall::withoutGlobalScopes()->with('venue', 'organization')->lockForUpdate()->findOrFail($hall->id);

            $this->availability->assertAvailable($hall, $slot->start, $slot->end);

            $package = $this->packageFor($hall, $attributes['package_id'] ?? null);
            $guests = (int) $attributes['guests'];
            $quote = $this->pricing->quote($hall, $slot, $guests, $package, (float) ($attributes['discount'] ?? 0));
            [$blockStart, $blockEnd] = $this->availability->blockingWindow($hall, $slot->start, $slot->end);

            $booking = new Booking([
                'customer_id' => $customer->id,
                'event_type_id' => $attributes['event_type_id'] ?? null,
                'package_id' => $package?->id,
                'created_by' => $actor?->id,
                'source' => $attributes['source'] ?? 'admin',
                'status' => $status,
                'event_date' => $slot->start->toDateString(),
                'session' => $slot->session,
                'start_at' => $slot->start,
                'end_at' => $slot->end,
                'block_start_at' => $blockStart,
                'block_end_at' => $blockEnd,
                'guests' => $guests,
                'hold_expires_at' => $status === BookingStatus::Tentative ? now()->addHours($hall->venue->holdHours()) : null,
                'customer_notes' => $attributes['customer_notes'] ?? null,
                'internal_notes' => $attributes['internal_notes'] ?? null,
                'confirmed_at' => $status === BookingStatus::Confirmed ? now() : null,
                'confirmed_by' => $status === BookingStatus::Confirmed ? $actor?->id : null,
            ] + collect($quote)->except('tax_rate')->all());

            // Ownership comes from the hall, never from request input.
            $booking->organization_id = $hall->organization_id;
            $booking->venue_id = $hall->venue_id;
            $booking->hall_id = $hall->id;
            $booking->save();

            $this->log($booking, $actor, "Booking created as {$status->label()}.");

            return $booking;
        }, 3);

        $this->notify($booking);

        return $booking;
    }

    /** Move a booking to another slot / hall of the same venue, re-checking conflicts. */
    public function reschedule(Booking $booking, Hall $hall, BookingSlot $slot, array $attributes, User $actor): Booking
    {
        if ((int) $hall->venue_id !== (int) $booking->venue_id) {
            throw new LogicException('A booking can only move between halls of the same venue.');
        }

        return DB::transaction(function () use ($booking, $hall, $slot, $attributes, $actor) {
            $hall = Hall::withoutGlobalScopes()->with('venue', 'organization')->lockForUpdate()->findOrFail($hall->id);
            $booking = Booking::withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);

            if (in_array($booking->status, [BookingStatus::Requested, BookingStatus::Tentative, BookingStatus::Confirmed], true)) {
                $this->availability->assertAvailable($hall, $slot->start, $slot->end, $booking->id);
            }

            $package = $this->packageFor($hall, $attributes['package_id'] ?? null);
            $guests = (int) $attributes['guests'];
            $discount = array_key_exists('discount', $attributes) ? (float) $attributes['discount'] : (float) $booking->discount;
            $quote = $this->pricing->quote($hall, $slot, $guests, $package, $discount);
            [$blockStart, $blockEnd] = $this->availability->blockingWindow($hall, $slot->start, $slot->end);

            $booking->fill([
                'event_type_id' => $attributes['event_type_id'] ?? $booking->event_type_id,
                'package_id' => $package?->id,
                'event_date' => $slot->start->toDateString(),
                'session' => $slot->session,
                'start_at' => $slot->start,
                'end_at' => $slot->end,
                'block_start_at' => $blockStart,
                'block_end_at' => $blockEnd,
                'guests' => $guests,
                'customer_notes' => $attributes['customer_notes'] ?? $booking->customer_notes,
                'internal_notes' => $attributes['internal_notes'] ?? $booking->internal_notes,
            ] + collect($quote)->except('tax_rate')->all());
            $booking->hall_id = $hall->id;

            if ($booking->isDirty(['start_at', 'end_at', 'hall_id'])) {
                $this->log($booking, $actor, "Rescheduled to {$hall->name}, {$slot->start->format('d M Y g:i A')} – {$slot->end->format('g:i A')}.");
            }
            $booking->save();

            return $booking;
        }, 3);
    }

    public function hold(Booking $booking, User $actor): Booking
    {
        return $this->transition($booking, BookingStatus::Tentative, $actor, [BookingStatus::Requested]);
    }

    public function confirm(Booking $booking, User $actor): Booking
    {
        return $this->transition($booking, BookingStatus::Confirmed, $actor, [BookingStatus::Requested, BookingStatus::Tentative]);
    }

    public function complete(Booking $booking, User $actor): Booking
    {
        return $this->transition($booking, BookingStatus::Completed, $actor, [BookingStatus::Confirmed]);
    }

    public function cancel(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        return $this->transition($booking, BookingStatus::Cancelled, $actor,
            [BookingStatus::Requested, BookingStatus::Tentative, BookingStatus::Confirmed], $reason);
    }

    /** @param array<int,BookingStatus> $from */
    private function transition(Booking $booking, BookingStatus $to, User $actor, array $from, ?string $reason = null): Booking
    {
        $booking = DB::transaction(function () use ($booking, $to, $actor, $from, $reason) {
            $hall = Hall::withoutGlobalScopes()->with('venue')->lockForUpdate()->findOrFail($booking->hall_id);
            $booking = Booking::withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, $from, true)) {
                throw new BookingConflictException("A {$booking->status->label()} booking cannot be changed to {$to->label()}.");
            }

            if ($to->blocksAvailability()) {
                $this->availability->assertAvailable($hall, $booking->start_at, $booking->end_at, $booking->id);
            }

            $booking->status = $to;
            match ($to) {
                BookingStatus::Tentative => $booking->hold_expires_at = now()->addHours($hall->venue->holdHours()),
                BookingStatus::Confirmed => $booking->forceFill(['confirmed_at' => now(), 'confirmed_by' => $actor->id, 'hold_expires_at' => null]),
                BookingStatus::Cancelled => $booking->forceFill(['cancelled_at' => now(), 'cancellation_reason' => $reason]),
                default => null,
            };
            $booking->save();

            $this->log($booking, $actor, "Status changed to {$to->label()}.".($reason ? " Reason: {$reason}" : ''));

            return $booking;
        }, 3);

        $this->notify($booking);

        return $booking;
    }

    private function packageFor(Hall $hall, mixed $packageId): ?Package
    {
        if (! $packageId) {
            return null;
        }

        // A package must belong to the hall's venue — otherwise it is ignored.
        return Package::withoutGlobalScopes()->where('venue_id', $hall->venue_id)->where('is_active', true)->find($packageId);
    }

    private function log(Booking $booking, ?User $actor, string $body): void
    {
        $entry = new Communication([
            'venue_id' => $booking->venue_id,
            'customer_id' => $booking->customer_id,
            'booking_id' => $booking->id,
            'user_id' => $actor?->id,
            'channel' => 'system',
            'direction' => 'internal',
            'body' => $body,
        ]);
        $entry->organization_id = $booking->organization_id;
        $entry->save();
    }

    private function notify(Booking $booking): void
    {
        $email = $booking->customer()->withoutGlobalScopes()->value('email');
        if (! $email) {
            return;
        }

        try {
            Notification::route('mail', $email)->notify(new BookingStatusChanged($booking));
        } catch (Throwable $e) {
            report($e); // never fail a booking because mail is misconfigured
        }
    }
}
