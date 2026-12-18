<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Communication;
use App\Models\Event;
use App\Models\Payment;
use App\Notifications\CustomerMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Throwable;

/** Payments, run-sheet events and client communication on a booking. */
class BookingActivityController extends Controller
{
    public function storePayment(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('recordPayment', $booking);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'type' => ['required', Rule::in(array_keys(Payment::TYPES))],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = new Payment($data + ['booking_id' => $booking->id, 'recorded_by' => $request->user()->id]);
        $payment->organization_id = $booking->organization_id;
        $payment->venue_id = $booking->venue_id;
        $payment->save();

        return back()->with('status', 'Payment recorded.');
    }

    public function storeEvent(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'coordinator' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $day = $booking->event_date->copy();
        $event = new Event([
            'booking_id' => $booking->id,
            'title' => $data['title'],
            'start_at' => $day->copy()->setTimeFromTimeString($data['start_time']),
            'end_at' => ! empty($data['end_time']) ? $day->copy()->setTimeFromTimeString($data['end_time']) : null,
            'coordinator' => $data['coordinator'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        $event->organization_id = $booking->organization_id;
        $event->venue_id = $booking->venue_id;
        $event->save();

        return back()->with('status', 'Added to the run sheet.');
    }

    public function destroyEvent(Booking $booking, Event $event): RedirectResponse
    {
        $this->authorize('update', $booking);
        abort_unless((int) $event->booking_id === (int) $booking->id, 404);
        $event->delete();

        return back();
    }

    public function storeCommunication(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('communicate', $booking);
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(Communication::CHANNELS))],
            'direction' => ['required', Rule::in(['inbound', 'outbound', 'internal'])],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'send_email' => ['nullable', 'boolean'],
        ]);

        $log = new Communication(collect($data)->except('send_email')->all() + [
            'venue_id' => $booking->venue_id, 'customer_id' => $booking->customer_id,
            'booking_id' => $booking->id, 'user_id' => $request->user()->id,
        ]);
        $log->organization_id = $booking->organization_id;
        $log->save();

        $message = 'Logged.';
        if ($request->boolean('send_email') && $data['channel'] === 'email' && ($email = $booking->customer?->email)) {
            try {
                Notification::route('mail', $email)->notify(new CustomerMessage($booking, $data['subject'] ?? 'Message from '.$booking->venue->name, $data['body']));
                $message = 'Email sent to '.$email.'.';
            } catch (Throwable $e) {
                report($e);
                $message = 'Logged, but the email could not be sent.';
            }
        }

        return back()->with('status', $message);
    }
}
