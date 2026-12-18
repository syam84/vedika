<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Communication;
use App\Models\Enquiry;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\User;
use App\Models\Venue;
use App\Services\CustomerResolver;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Enquiry::class);
        $status = $request->validate(['status' => ['nullable', Rule::in(array_merge(['open', 'all'], array_keys(EnquiryStatus::options())))]])['status'] ?? 'open';

        $enquiries = Enquiry::query()->visibleTo($request->user())->inSelectedVenue()
            ->with(['venue:id,name', 'hall:id,name', 'eventType:id,name', 'assignee:id,name'])
            ->when($status === 'open', fn ($q) => $q->whereIn('status', [EnquiryStatus::New->value, EnquiryStatus::Contacted->value]))
            ->when(! in_array($status, ['open', 'all'], true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.enquiries.index', compact('enquiries', 'status'));
    }

    public function create(Request $request, TenantContext $tenant): View
    {
        return view('admin.enquiries.form', $this->formData($request) + [
            'enquiry' => new Enquiry(['venue_id' => $tenant->venueId(), 'source' => 'phone']),
        ]);
    }

    public function store(Request $request, CustomerResolver $customers): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);
        $venue = Venue::query()->visibleTo($user)->findOrFail($data['venue_id']);
        $this->authorize('create', [Enquiry::class, $venue]);

        $customer = $customers->resolve($user->organization_id, $data);
        $enquiry = new Enquiry(collect($data)->except('venue_id')->all() + ['customer_id' => $customer->id, 'status' => EnquiryStatus::New]);
        $enquiry->organization_id = $venue->organization_id;
        $enquiry->venue_id = $venue->id;
        $enquiry->save();

        return redirect()->route('admin.enquiries.show', $enquiry)->with('status', 'Enquiry registered.');
    }

    public function show(Request $request, Enquiry $enquiry): View
    {
        $this->authorize('view', $enquiry);
        $enquiry->load(['venue', 'hall', 'eventType', 'assignee', 'customer', 'booking', 'communications.user']);

        $staff = User::query()->where('organization_id', $enquiry->organization_id)
            ->where('role', '!=', UserRole::Customer->value)->orderBy('name')->get(['id', 'name']);

        return view('admin.enquiries.show', compact('enquiry', 'staff'));
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $this->authorize('update', $enquiry);
        $data = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('organization_id', $enquiry->organization_id)],
            'follow_up_at' => ['nullable', 'date'],
        ]);
        $enquiry->update($data);

        return back()->with('status', 'Enquiry updated.');
    }

    public function storeCommunication(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $this->authorize('update', $enquiry);
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(Communication::CHANNELS))],
            'direction' => ['required', Rule::in(['inbound', 'outbound', 'internal'])],
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $log = new Communication($data + ['venue_id' => $enquiry->venue_id, 'customer_id' => $enquiry->customer_id, 'enquiry_id' => $enquiry->id, 'user_id' => $request->user()->id]);
        $log->organization_id = $enquiry->organization_id;
        $log->save();

        if ($enquiry->status === EnquiryStatus::New && $data['direction'] === 'outbound') {
            $enquiry->update(['status' => EnquiryStatus::Contacted]);
        }

        return back()->with('status', 'Logged.');
    }

    private function validated(Request $request): array
    {
        $orgId = $request->user()->organization_id;

        return $request->validate([
            'venue_id' => ['required', 'integer'],
            'hall_id' => ['nullable', Rule::exists('halls', 'id')->where('venue_id', $request->integer('venue_id'))],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'event_type_id' => ['nullable', Rule::exists('event_types', 'id')->where('organization_id', $orgId)],
            'event_date' => ['nullable', 'date'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'source' => ['required', Rule::in(['phone', 'walk_in', 'website', 'referral'])],
            'message' => ['nullable', 'string', 'max:2000'],
            'follow_up_at' => ['nullable', 'date'],
        ]);
    }

    private function formData(Request $request): array
    {
        $venues = Venue::query()->visibleTo($request->user())->active()->orderBy('name')->get(['id', 'name', 'organization_id']);

        return [
            'venues' => $venues,
            'halls' => Hall::query()->whereIn('venue_id', $venues->pluck('id'))->active()->orderBy('name')->get(['id', 'name', 'venue_id']),
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
