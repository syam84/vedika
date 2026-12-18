<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);
        $term = $request->string('q')->trim()->toString();
        $user = $request->user();

        $customers = Customer::query()->visibleTo($user)
            ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->withCount(['bookings' => fn ($q) => $q->visibleTo($user)])
            ->withMax(['bookings' => fn ($q) => $q->visibleTo($user)], 'event_date')
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.customers.index', compact('customers', 'term'));
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorize('view', $customer);
        $user = $request->user();

        // Even on the customer page, only bookings/enquiries from the user's venues are shown.
        $bookings = Booking::query()->visibleTo($user)->where('customer_id', $customer->id)
            ->with(['hall:id,name', 'venue:id,name', 'payments:id,booking_id,amount,type'])->orderByDesc('start_at')->get();
        $enquiries = Enquiry::query()->visibleTo($user)->where('customer_id', $customer->id)->with('venue:id,name')->latest()->get();
        $communications = $customer->communications()
            ->where(fn ($q) => $q->whereNull('venue_id')->orWhereIn('venue_id', $user->accessibleVenueIds()))
            ->with('user:id,name')->limit(30)->get();

        return view('admin.customers.show', compact('customer', 'bookings', 'enquiries', 'communications'));
    }
}
