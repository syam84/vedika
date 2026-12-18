<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerMessage extends Notification
{
    public function __construct(public Booking $booking, public string $subjectLine, public string $body)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subjectLine)->greeting('Hello '.$this->booking->customer->name.',');
        foreach (preg_split('/\R{2,}/', trim($this->body)) as $paragraph) {
            $mail->line($paragraph);
        }

        return $mail->line('Booking reference: '.$this->booking->reference)->salutation('— '.$this->booking->venue->name);
    }
}
