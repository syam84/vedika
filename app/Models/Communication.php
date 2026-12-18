<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\ScopedToVenue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    use BelongsToOrganization, ScopedToVenue;

    public const CHANNELS = ['call' => 'Phone call', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'sms' => 'SMS', 'meeting' => 'Meeting', 'note' => 'Internal note', 'system' => 'System'];

    protected $fillable = ['organization_id', 'venue_id', 'customer_id', 'booking_id', 'enquiry_id', 'user_id', 'channel', 'direction', 'subject', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? ucfirst($this->channel);
    }
}
