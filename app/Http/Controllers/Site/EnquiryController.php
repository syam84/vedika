<?php

namespace App\Http\Controllers\Site;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Communication;
use App\Models\Enquiry;
use App\Models\Venue;
use App\Services\CustomerResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnquiryController extends Controller
{
    public function store(Request $request, Venue $venue, CustomerResolver $customers): RedirectResponse
    {
        abort_unless($venue->isActive(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'hall_id' => ['nullable', Rule::exists('halls', 'id')->where('venue_id', $venue->id)],
            'event_type_id' => ['nullable', Rule::exists('event_types', 'id')->where('organization_id', $venue->organization_id)],
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'message' => ['nullable', 'string', 'max:1500'],
        ]);

        $customer = $customers->resolve($venue->organization_id, $data, $request->user());

        $enquiry = new Enquiry($data + ['customer_id' => $customer->id, 'source' => 'website', 'status' => EnquiryStatus::New]);
        $enquiry->organization_id = $venue->organization_id;
        $enquiry->venue_id = $venue->id;
        $enquiry->save();

        $log = new Communication([
            'venue_id' => $venue->id, 'customer_id' => $customer->id, 'enquiry_id' => $enquiry->id,
            'channel' => 'system', 'direction' => 'inbound', 'body' => 'Enquiry submitted from the website.',
        ]);
        $log->organization_id = $venue->organization_id;
        $log->save();

        return back()->with('status', 'Thank you! '.$venue->name.' will call you back shortly.');
    }
}
