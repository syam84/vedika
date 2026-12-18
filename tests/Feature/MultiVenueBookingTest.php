<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\Organization;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\BookingSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiVenueBookingTest extends TestCase
{
    use RefreshDatabase;

    private function org(string $name): Organization
    {
        return Organization::create(['name' => $name, 'status' => 'active']);
    }

    private function venue(Organization $org, string $name): Venue
    {
        return Venue::create(['organization_id' => $org->id, 'name' => $name, 'city' => 'Kozhikode', 'status' => 'active']);
    }

    private function hall(Venue $venue, string $name, int $setup = 60, int $cleanup = 60): Hall
    {
        return Hall::create(['organization_id' => $venue->organization_id, 'venue_id' => $venue->id, 'name' => $name,
            'max_capacity' => 800, 'min_guests' => 50, 'base_price' => 100000, 'setup_minutes' => $setup, 'cleanup_minutes' => $cleanup]);
    }

    private function book(Hall $hall, string $date, string $session, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $customer = Customer::create(['organization_id' => $hall->organization_id, 'name' => 'Test '.uniqid(), 'email' => uniqid().'@example.com']);

        return app(BookingService::class)->create($hall, $customer, BookingSlot::resolve($hall, $date, $session), ['guests' => 300], $status);
    }

    public function test_same_hall_overlap_is_rejected(): void
    {
        $hall = $this->hall($this->venue($this->org('A'), 'Venue A'), 'A1');
        $this->book($hall, '2030-02-15', 'morning');

        $this->expectException(BookingConflictException::class);
        $this->book($hall, '2030-02-15', 'full_day');
    }

    public function test_setup_and_cleanup_buffers_are_respected(): void
    {
        // Morning ends 14:00 (+90 cleanup = 15:30); evening starts 16:00 (−90 setup = 14:30) → overlap.
        $hall = $this->hall($this->venue($this->org('A'), 'Venue A'), 'A1', 90, 90);
        $this->book($hall, '2030-02-15', 'morning');

        $this->expectException(BookingConflictException::class);
        $this->book($hall, '2030-02-15', 'evening');
    }

    public function test_back_to_back_sessions_fit_when_buffers_allow(): void
    {
        $hall = $this->hall($this->venue($this->org('A'), 'Venue A'), 'A1', 60, 60);
        $this->book($hall, '2030-02-15', 'morning');
        $this->book($hall, '2030-02-15', 'evening');

        $this->assertSame(2, Booking::count());
    }

    public function test_other_halls_and_other_venues_are_not_blocked(): void
    {
        $org = $this->org('A');
        $venueA = $this->venue($org, 'Venue A');
        $a1 = $this->hall($venueA, 'A1');
        $a2 = $this->hall($venueA, 'A2');
        $b1 = $this->hall($this->venue($org, 'Venue B'), 'B1');

        $this->book($a1, '2030-02-15', 'full_day');
        $this->book($a2, '2030-02-15', 'full_day');
        $this->book($b1, '2030-02-15', 'full_day');

        $this->assertSame(3, Booking::count());
    }

    public function test_requested_bookings_do_not_block_until_confirmed(): void
    {
        $hall = $this->hall($this->venue($this->org('A'), 'Venue A'), 'A1');
        $first = $this->book($hall, '2030-02-15', 'morning', BookingStatus::Requested);
        $second = $this->book($hall, '2030-02-15', 'morning', BookingStatus::Requested);
        $admin = User::factory()->create(['organization_id' => $hall->organization_id, 'role' => UserRole::OrgAdmin]);

        app(BookingService::class)->confirm($first, $admin);

        $this->expectException(BookingConflictException::class);
        app(BookingService::class)->confirm($second, $admin);
    }

    public function test_venue_staff_cannot_open_another_venues_booking(): void
    {
        $org = $this->org('A');
        $venueA = $this->venue($org, 'Venue A');
        $venueB = $this->venue($org, 'Venue B');
        $bookingB = $this->book($this->hall($venueB, 'B1'), '2030-02-15', 'morning');

        $staff = User::factory()->create(['organization_id' => $org->id, 'role' => UserRole::BookingStaff]);
        $staff->venues()->attach($venueA->id);

        $this->actingAs($staff)->get(route('admin.bookings.show', $bookingB))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.bookings.index'))->assertOk()->assertDontSee($bookingB->reference);
    }

    public function test_organizations_are_isolated(): void
    {
        $orgA = $this->org('A');
        $orgB = $this->org('B');
        $bookingB = $this->book($this->hall($this->venue($orgB, 'Other company venue'), 'X1'), '2030-02-15', 'morning');

        $adminA = User::factory()->create(['organization_id' => $orgA->id, 'role' => UserRole::OrgAdmin]);

        // Global tenant scope makes the record invisible → 404 at route-model binding.
        $this->actingAs($adminA)->get(route('admin.bookings.show', $bookingB))->assertNotFound();
        $this->actingAs($adminA)->get(route('admin.venues.show', $bookingB->venue_id))->assertNotFound();
    }

    public function test_venue_selector_rejects_unassigned_venue(): void
    {
        $org = $this->org('A');
        $venueA = $this->venue($org, 'Venue A');
        $venueB = $this->venue($org, 'Venue B');
        $manager = User::factory()->create(['organization_id' => $org->id, 'role' => UserRole::VenueManager]);
        $manager->venues()->attach($venueA->id);

        $this->actingAs($manager)->post(route('admin.switch-venue'), ['venue_id' => $venueB->id])->assertForbidden();
    }

    public function test_public_search_and_venue_page(): void
    {
        $venue = $this->venue($this->org('A'), 'Kozhikode Wedding Centre');
        $this->hall($venue, 'Grand Mandapam');

        $this->get(route('venues.index', ['location' => 'Kozhikode', 'guests' => 500, 'type' => 'indoor']))
            ->assertOk()->assertSee('Grand Mandapam');
        $this->get(route('venues.show', $venue))->assertOk()->assertSee('Compare halls');
    }
}
