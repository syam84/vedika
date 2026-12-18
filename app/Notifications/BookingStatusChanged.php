<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['hall' => fn ($q) => $q->withoutGlobalScopes(), 'venue' => fn ($q) => $q->withoutGlobalScopes()]);

        $headline = match ($b->status) {
            BookingStatus::Requested => 'We received your booking request',
            BookingStatus::Tentative => 'Your date is on hold',
            BookingStatus::Confirmed => 'Your booking is confirmed',
            BookingStatus::Cancelled => 'Your booking was cancelled',
            BookingStatus::Completed => 'Thank you for celebrating with us',
        };

        return (new MailMessage)
            ->subject("{$headline} — {$b->reference}")
            ->greeting($headline)
            ->line("Venue: {$b->venue->name}")
            ->line("Hall: {$b->hall->name}")
            ->line('Date: '.$b->start_at->format('l, d F Y').' ('.$b->timeRange().')')
            ->line("Guests: {$b->guests}")
            ->line('Estimated total: '.Format::inr($b->total))
            ->line("Reference: {$b->reference}");
    }
}
