<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\EnquiryStatus;
use App\Enums\UserRole;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Communication;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\Organization;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Services\AvailabilityService;
use App\Services\BookingSlot;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Realistic demo data: two independent venue companies, six venues across Kerala,
 * sixteen halls, ~5 months of history and ~6 months of future bookings.
 * Deterministic (fixed random seed) so screenshots are repeatable.
 */
class DemoSeeder extends Seeder
{
    private array $usedSlots = [];

    private const FIRST = ['Arjun', 'Fathima', 'Anjali', 'Rahul', 'Aysha', 'Vishnu', 'Sneha', 'Mohammed', 'Lakshmi', 'Joel', 'Nikhil', 'Hiba', 'Devika', 'Aswin', 'Meera', 'Sanjay', 'Nandana', 'Rizwan', 'Gopika', 'Abhijith', 'Shabna', 'Kiran', 'Athira', 'Nazim', 'Reshma', 'Jithin', 'Diya', 'Amal', 'Parvathy', 'Sreehari'];

    private const LAST = ['Menon', 'Rahman', 'Nair', 'Krishnan', 'Beevi', 'Prasad', 'Thomas', 'Shafi', 'Pillai', 'Mathew', 'Das', 'Noor', 'Varma', 'Kurup', 'Joseph', 'Kumar', 'Haris', 'Panicker', 'Ali', 'George'];

    public function run(): void
    {
        mt_srand(20260215);
        $password = Hash::make('password');
        $pricing = app(PricingService::class);
        $availability = app(AvailabilityService::class);

        // ───────────────────────── Organizations ─────────────────────────
        $malabar = Organization::create([
            'name' => 'Malabar Celebrations Pvt Ltd', 'slug' => 'malabar-celebrations',
            'registration_number' => 'U55101KL2015PTC039812', 'email' => 'hello@malabarcelebrations.test',
            'phone' => '+91 495 276 1100', 'website' => 'https://malabarcelebrations.test',
            'address' => 'Mavoor Road, Kozhikode, Kerala 673004', 'status' => 'active', 'settings' => ['tax_rate' => 18],
        ]);
        $travancore = Organization::create([
            'name' => 'Travancore Events & Venues', 'slug' => 'travancore-events',
            'registration_number' => 'U74999KL2018PTC052230', 'email' => 'events@travancore.test',
            'phone' => '+91 471 255 3300', 'address' => 'MG Road, Thiruvananthapuram, Kerala 695001',
            'status' => 'active', 'settings' => ['tax_rate' => 18],
        ]);

        foreach ([$malabar, $travancore] as $org) {
            foreach (['Wedding', 'Reception', 'Engagement', 'Mehendi & Haldi', 'Birthday', 'Corporate event'] as $name) {
                EventType::create(['organization_id' => $org->id, 'name' => $name, 'is_active' => true]);
            }
        }

        // ───────────────────────── Venues & halls ─────────────────────────
        $catalog = [
            [$malabar, [
                'name' => 'Kozhikode Wedding Centre', 'slug' => 'kozhikode-wedding-centre', 'city' => 'Kozhikode',
                'address' => 'Mavoor Road, Arayidathupalam', 'postal_code' => '673004', 'latitude' => 11.2588, 'longitude' => 75.7804,
                'contact_person' => 'Shameer K', 'contact_phone' => '+91 98470 11200', 'contact_email' => 'kozhikode@malabarcelebrations.test',
                'description' => 'A landmark wedding destination in the heart of Kozhikode with a grand pillared mandapam, a garden lawn for evening receptions and an in-house sadya kitchen that has served Malabar weddings for over a decade.',
            ], [
                ['Grand Mandapam', 'indoor', 1200, 300, 150000, 'Centrally air-conditioned hall with a 40 ft stage and traditional kalvilakku lighting.', ['Central AC', '40 ft stage', 'Bridal suite', 'Dining for 600', 'Parking for 250 cars', 'Generator backup'], 60, 60],
                ['Pearl Hall', 'indoor', 600, 150, 75000, 'An elegant mid-size hall ideal for receptions, engagements and Nikah ceremonies.', ['AC', 'LED wall', 'Green room', 'Dining for 300', 'Valet parking'], 60, 60],
                ['Garden Lawn', 'outdoor', 800, 200, 90000, 'Landscaped lawn with fairy-light canopies, perfect for sunset receptions.', ['Fairy-light canopy', 'Open-air stage', 'Rain cover option', 'Live counter area'], 120, 90],
                ['Rose Room', 'indoor', 150, 30, 25000, 'Intimate banquet room for engagements, haldi and family gatherings.', ['AC', 'Projector', 'Private dining'], 45, 45, 6000],
            ]],
            [$malabar, [
                'name' => 'Calicut Beach Convention Centre', 'slug' => 'calicut-beach-convention-centre', 'city' => 'Kozhikode',
                'address' => 'Beach Road, near Lions Park', 'postal_code' => '673032', 'latitude' => 11.2633, 'longitude' => 75.7690,
                'contact_person' => 'Divya R', 'contact_phone' => '+91 98470 11300', 'contact_email' => 'beach@malabarcelebrations.test',
                'description' => 'Sea-facing convention centre on Calicut beach, known for glass-walled receptions and evening sea breeze on the terrace.',
            ], [
                ['Sea Breeze Hall', 'indoor', 800, 200, 110000, 'Glass-walled hall with panoramic views of the Arabian Sea.', ['Central AC', 'Sea view', 'Stage & LED wall', 'Bridal room', 'Dining for 400'], 60, 60],
                ['Sunset Terrace', 'semi_outdoor', 350, 80, 60000, 'Covered rooftop terrace for receptions and sangeet nights.', ['Covered roof', 'Sound system', 'Bar counter', 'Sea view'], 60, 60],
            ]],
            [$malabar, [
                'name' => 'Kochi Grand Wedding Hall', 'slug' => 'kochi-grand-wedding-hall', 'city' => 'Kochi',
                'address' => 'Seaport–Airport Road, Kakkanad', 'postal_code' => '682030', 'latitude' => 10.0159, 'longitude' => 76.3419,
                'contact_person' => 'Thomas Varghese', 'contact_phone' => '+91 98470 22100', 'contact_email' => 'kochi@malabarcelebrations.test',
                'description' => 'A modern wedding complex minutes from Infopark with a 1,000-seat crystal ballroom and a waterside deck for cocktail receptions.',
            ], [
                ['Crystal Ballroom', 'indoor', 1000, 250, 200000, 'Pillarless ballroom with crystal chandeliers and a double-height ceiling.', ['Central AC', 'Pillarless', 'Chandeliers', 'Twin bridal suites', 'Dining for 500', 'Basement parking'], 120, 90],
                ['Marine Deck', 'outdoor', 400, 100, 110000, 'Waterside deck overlooking the backwaters.', ['Waterfront', 'Ambient lighting', 'Live counters', 'Rain cover option'], 90, 60],
                ['Sapphire Hall', 'indoor', 500, 120, 85000, 'Versatile hall for receptions, engagements and corporate events.', ['AC', 'Stage', 'Projector', 'Dining for 250'], 60, 60],
            ]],
            [$malabar, [
                'name' => 'Wayanad Lake View Resort', 'slug' => 'wayanad-lake-view-resort', 'city' => 'Wayanad',
                'address' => 'Pookode Lake Road, Vythiri', 'postal_code' => '673576', 'latitude' => 11.5427, 'longitude' => 76.0284,
                'contact_person' => 'Anoop M', 'contact_phone' => '+91 98470 33100', 'contact_email' => 'wayanad@malabarcelebrations.test',
                'description' => 'A destination-wedding resort among the misty hills of Wayanad, with a lakeside lawn, a heritage hall and cottages for 120 guests.',
            ], [
                ['Lakeside Lawn', 'outdoor', 500, 80, 120000, 'Open lawn on the lake edge with the Western Ghats as backdrop.', ['Lake view', 'Mandap setup', 'Bonfire area', 'Guest cottages'], 180, 120],
                ['Misty Pavilion', 'semi_outdoor', 300, 50, 80000, 'Timber pavilion with open sides and hill views.', ['Timber pavilion', 'Hill view', 'Sound system'], 120, 60],
                ['Heritage Hall', 'indoor', 250, 40, 60000, 'Kerala-style nalukettu hall for traditional ceremonies.', ['Traditional architecture', 'Central courtyard', 'AC'], 60, 60],
            ]],
            [$travancore, [
                'name' => 'Thiruvananthapuram Royal Convention Centre', 'slug' => 'trivandrum-royal-convention-centre', 'city' => 'Thiruvananthapuram',
                'address' => 'Kowdiar Road', 'postal_code' => '695003', 'latitude' => 8.5241, 'longitude' => 76.9366,
                'contact_person' => 'Sreekumar P', 'contact_phone' => '+91 94470 44100', 'contact_email' => 'royal@travancore.test',
                'description' => 'The capital’s premier convention centre with a 1,500-seat royal hall and a lotus-themed banquet for smaller ceremonies.',
            ], [
                ['Royal Hall', 'indoor', 1500, 400, 225000, 'Grand hall with palace-inspired interiors.', ['Central AC', 'Grand stage', 'Dining for 800', 'Parking for 300 cars'], 120, 90],
                ['Lotus Hall', 'indoor', 400, 80, 70000, 'Banquet hall with lotus-pond entrance.', ['AC', 'Stage', 'Dining for 200'], 60, 60],
            ]],
            [$travancore, [
                'name' => 'Kollam Backwater Wedding Venue', 'slug' => 'kollam-backwater-wedding-venue', 'city' => 'Kollam',
                'address' => 'Ashtamudi Lake, Kadavoor', 'postal_code' => '691008', 'latitude' => 8.9020, 'longitude' => 76.5960,
                'contact_person' => 'Biju Thomas', 'contact_phone' => '+91 94470 55100', 'contact_email' => 'kollam@travancore.test',
                'description' => 'Lakeside venue on Ashtamudi with houseboat arrivals and a coir-heritage hall.',
            ], [
                ['Backwater Lawn', 'outdoor', 600, 120, 95000, 'Lawn on the Ashtamudi shore with houseboat jetty.', ['Waterfront', 'Houseboat jetty', 'Mandap setup'], 120, 90],
                ['Coir Hall', 'indoor', 300, 60, 55000, 'Hall with coir-craft interiors.', ['AC', 'Stage', 'Dining for 150'], 60, 60],
            ]],
        ];

        $venues = [];
        foreach ($catalog as [$org, $venueData, $halls]) {
            $venue = Venue::create($venueData + [
                'organization_id' => $org->id, 'state' => 'Kerala', 'country' => 'India', 'status' => 'active',
                'operating_hours' => ['open' => '07:00', 'close' => '23:30'],
                'settings' => ['hold_hours' => 48, 'advance_percent' => 30, 'online_requests' => true],
            ]);
            foreach ($halls as $h) {
                $hourly = $h[9] ?? null;
                Hall::create([
                    'organization_id' => $org->id, 'venue_id' => $venue->id, 'name' => $h[0], 'space_type' => $h[1],
                    'max_capacity' => $h[2], 'min_guests' => $h[3], 'base_price' => $h[4], 'description' => $h[5],
                    'facilities' => $h[6], 'setup_minutes' => $h[7], 'cleanup_minutes' => $h[8],
                    'pricing_type' => $hourly ? 'hourly' : 'session', 'hourly_rate' => $hourly,
                    'operating_hours' => ['open' => '07:00', 'close' => '23:30'],
                    'booking_rules' => ['sessions' => Hall::DEFAULT_SESSIONS, 'full_day_multiplier' => 1.7, 'min_notice_days' => 1],
                    'status' => 'active',
                ]);
            }
            foreach ([
                ['Kerala Sadya', 'per_guest', 450, 'Traditional 24-item sadya on banana leaf.', ['24-item sadya', 'Payasam (2 kinds)', 'Serving staff', 'Banana-leaf service']],
                ['Royal Wedding Package', 'per_guest', 950, 'Sadya or Malabar biryani, stage decor and photography.', ['Choice of sadya or biryani', 'Floral stage decor', 'Welcome drinks', 'Photography (6 hrs)', 'Bridal room styling']],
                ['Decor & Stage', 'flat', 45000, 'Stage, entrance and mandap decoration.', ['Floral mandap', 'Entrance arch', 'Aisle décor', 'Stage lighting']],
            ] as [$name, $type, $price, $desc, $inc]) {
                Package::create(['organization_id' => $org->id, 'venue_id' => $venue->id, 'name' => $name, 'price_type' => $type, 'price' => $price, 'description' => $desc, 'inclusions' => $inc, 'is_active' => true]);
            }
            $venues[$venue->slug] = $venue->load('halls');
        }

        // ───────────────────────── Users & roles ─────────────────────────
        $mk = fn (array $a) => User::create($a + ['password' => $password, 'is_active' => true, 'email_verified_at' => now()]);

        $orgAdmin = $mk(['name' => 'Syam Kumar', 'email' => 'admin@malabar.test', 'phone' => '+91 98470 10000', 'organization_id' => $malabar->id, 'role' => UserRole::OrgAdmin]);
        $kozManager = $mk(['name' => 'Shameer Kunnath', 'email' => 'manager.kozhikode@malabar.test', 'phone' => '+91 98470 11200', 'organization_id' => $malabar->id, 'role' => UserRole::VenueManager]);
        $kochiManager = $mk(['name' => 'Thomas Varghese', 'email' => 'manager.kochi@malabar.test', 'phone' => '+91 98470 22100', 'organization_id' => $malabar->id, 'role' => UserRole::VenueManager]);
        $wayManager = $mk(['name' => 'Anoop Mathew', 'email' => 'manager.wayanad@malabar.test', 'organization_id' => $malabar->id, 'role' => UserRole::VenueManager]);
        $staff = $mk(['name' => 'Nisha Pradeep', 'email' => 'staff@malabar.test', 'organization_id' => $malabar->id, 'role' => UserRole::BookingStaff]);
        $reception = $mk(['name' => 'Ameen Rasheed', 'email' => 'reception@malabar.test', 'organization_id' => $malabar->id, 'role' => UserRole::Receptionist]);
        $tvAdmin = $mk(['name' => 'Lekha Pillai', 'email' => 'admin@travancore.test', 'organization_id' => $travancore->id, 'role' => UserRole::OrgAdmin]);
        $tvStaff = $mk(['name' => 'Biju Thomas', 'email' => 'staff@travancore.test', 'organization_id' => $travancore->id, 'role' => UserRole::BookingStaff]);
        $customerUser = $mk(['name' => 'Anjali Nair', 'email' => 'customer@example.test', 'phone' => '+91 98950 12345', 'role' => UserRole::Customer]);

        $kozManager->venues()->attach([$venues['kozhikode-wedding-centre']->id, $venues['calicut-beach-convention-centre']->id]);
        $kochiManager->venues()->attach($venues['kochi-grand-wedding-hall']->id);
        $wayManager->venues()->attach($venues['wayanad-lake-view-resort']->id);
        $staff->venues()->attach($venues['kozhikode-wedding-centre']->id);
        $reception->venues()->attach($venues['kochi-grand-wedding-hall']->id);
        $tvStaff->venues()->attach([$venues['trivandrum-royal-convention-centre']->id, $venues['kollam-backwater-wedding-venue']->id]);

        $staffByOrg = [
            $malabar->id => [$orgAdmin, $kozManager, $kochiManager, $staff, $reception, $wayManager],
            $travancore->id => [$tvAdmin, $tvStaff],
        ];

        // ───────────────────────── Customers ─────────────────────────
        $customers = [];
        foreach ([$malabar, $travancore] as $org) {
            $used = [];
            for ($i = 0; $i < 42; $i++) {
                do {
                    $name = self::FIRST[mt_rand(0, count(self::FIRST) - 1)].' '.self::LAST[mt_rand(0, count(self::LAST) - 1)];
                } while (isset($used[$name]));
                $used[$name] = true;
                $customers[$org->id][] = Customer::create([
                    'organization_id' => $org->id, 'name' => $name,
                    'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
                    'phone' => '+91 9'.mt_rand(4, 9).mt_rand(100, 999).' '.mt_rand(10000, 99999),
                ]);
            }
        }
        // The demo portal customer books with Malabar.
        $anjali = Customer::create(['organization_id' => $malabar->id, 'user_id' => $customerUser->id, 'name' => 'Anjali Nair', 'email' => 'customer@example.test', 'phone' => '+91 98950 12345']);

        $eventTypes = EventType::all()->groupBy('organization_id');
        $packages = Package::all()->groupBy('venue_id');

        // ───────────────────────── Bookings ─────────────────────────
        $makeBooking = function (Hall $hall, Customer $customer, Carbon $day, string $session, BookingStatus $status, array $extra = []) use ($pricing, $availability, $eventTypes, $packages, $staffByOrg) {
            $key = $hall->id.'|'.$day->toDateString();
            $slots = $this->usedSlots[$key] ?? [];
            if (in_array('full_day', $slots, true) || ($session === 'full_day' && $slots) || in_array($session, $slots, true)) {
                return null;
            }

            $slot = BookingSlot::resolve($hall, $day->toDateString(), $session);
            if ($status->blocksAvailability() && ! $availability->isAvailable($hall, $slot->start, $slot->end)) {
                return null;
            }

            $guests = $extra['guests'] ?? (int) (round(mt_rand($hall->min_guests, $hall->max_capacity) / 10) * 10);
            $types = $eventTypes[$hall->organization_id];
            $type = $extra['event_type'] ?? $types[mt_rand(0, 100) < 62 ? 0 : mt_rand(1, $types->count() - 1)];
            $venuePackages = $packages[$hall->venue_id];
            $package = $extra['package'] ?? (mt_rand(0, 100) < 65 ? $venuePackages[mt_rand(0, 1)] : null);
            $discount = mt_rand(0, 100) < 20 ? mt_rand(1, 4) * 5000 : 0;
            $quote = $pricing->quote($hall, $slot, $guests, $package, $discount);
            [$bs, $be] = $availability->blockingWindow($hall, $slot->start, $slot->end);

            $team = $staffByOrg[$hall->organization_id];
            $creator = $team[mt_rand(0, count($team) - 1)];
            $createdAt = $day->copy()->subDays(mt_rand(20, 150))->setTime(mt_rand(9, 19), mt_rand(0, 59));
            if ($createdAt->isFuture()) {
                $createdAt = now()->subDays(mt_rand(1, 10));
            }

            $confirmedAt = $createdAt->copy()->addDays(mt_rand(1, 5));
            if ($confirmedAt->isFuture()) {
                $confirmedAt = now()->subHours(mt_rand(1, 20));
            }

            $booking = new Booking([
                'customer_id' => $customer->id, 'event_type_id' => $type->id, 'package_id' => $package?->id,
                'created_by' => $status === BookingStatus::Requested ? null : $creator->id,
                'source' => $status === BookingStatus::Requested ? 'website' : ['phone', 'walk_in', 'admin', 'website'][mt_rand(0, 3)],
                'status' => $status, 'event_date' => $day->toDateString(), 'session' => $session,
                'start_at' => $slot->start, 'end_at' => $slot->end, 'block_start_at' => $bs, 'block_end_at' => $be,
                'guests' => $guests,
                'hold_expires_at' => $status === BookingStatus::Tentative ? now()->addHours(mt_rand(6, 46)) : null,
                'confirmed_at' => in_array($status, [BookingStatus::Confirmed, BookingStatus::Completed], true) ? $confirmedAt : null,
                'confirmed_by' => in_array($status, [BookingStatus::Confirmed, BookingStatus::Completed], true) ? $creator->id : null,
                'cancelled_at' => $status === BookingStatus::Cancelled ? $confirmedAt : null,
                'cancellation_reason' => $status === BookingStatus::Cancelled ? ['Date changed by family', 'Moved to a smaller venue', 'Budget constraints'][mt_rand(0, 2)] : null,
                'customer_notes' => mt_rand(0, 100) < 40 ? ['Muhurtham at 10:30 AM, need nadaswaram space near stage.', 'Vegetarian sadya only; 2 payasams.', 'Malabar biryani for 60% of guests.', 'Need wheelchair access for grandparents.', 'Prefer yellow & white floral theme.'][mt_rand(0, 4)] : null,
            ] + collect($quote)->except('tax_rate')->all());
            $booking->organization_id = $hall->organization_id;
            $booking->venue_id = $hall->venue_id;
            $booking->hall_id = $hall->id;
            $booking->created_at = $createdAt;
            $booking->updated_at = $createdAt;
            $booking->save();

            $this->usedSlots[$key][] = $session;

            $this->seedActivity($booking, $creator);

            return $booking;
        };

        $now = now()->startOfDay();
        foreach ($venues as $venue) {
            foreach ($venue->halls as $hall) {
                $popularity = $hall->max_capacity >= 800 ? 0.30 : ($hall->max_capacity >= 400 ? 0.24 : 0.16);
                for ($d = -150; $d <= 200; $d++) {
                    $day = $now->copy()->addDays($d);
                    // Weddings cluster on weekends and in the peak season (Nov–Feb, Apr–May).
                    $weight = $popularity * (in_array($day->dayOfWeek, [0, 6], true) ? 2.1 : 0.7)
                        * (in_array($day->month, [11, 12, 1, 2, 4, 5], true) ? 1.35 : 0.75)
                        * ($d > 120 ? 0.45 : 1);
                    if (mt_rand(0, 1000) / 1000 > $weight) {
                        continue;
                    }

                    $session = ['morning', 'morning', 'evening', 'full_day'][mt_rand(0, 3)];
                    if ($d < 0) {
                        $status = mt_rand(0, 100) < 92 ? BookingStatus::Completed : BookingStatus::Cancelled;
                    } else {
                        $r = mt_rand(0, 100);
                        $status = $r < 64 ? BookingStatus::Confirmed : ($r < 76 ? BookingStatus::Tentative : ($r < 90 ? BookingStatus::Requested : BookingStatus::Cancelled));
                        if ($status === BookingStatus::Tentative && $d > 40) {
                            $status = BookingStatus::Confirmed;
                        }
                    }
                    $list = $customers[$hall->organization_id];
                    $makeBooking($hall, $list[mt_rand(0, count($list) - 1)], $day, $session, $status);

                    // Busy weekend days often get an evening reception too.
                    if ($session === 'morning' && in_array($day->dayOfWeek, [0, 6], true) && mt_rand(0, 100) < 35) {
                        $makeBooking($hall, $list[mt_rand(0, count($list) - 1)], $day, 'evening', $d < 0 ? BookingStatus::Completed : BookingStatus::Confirmed);
                    }
                }
            }
        }

        // ── The demo search: Kozhikode · 15 Feb · 500 guests · Indoor ──
        $feb15 = Carbon::create(now()->year, 2, 15);
        if ($feb15->isPast()) {
            $feb15->addYear();
        }
        $grand = $venues['kozhikode-wedding-centre']->halls->firstWhere('name', 'Grand Mandapam');
        $pearl = $venues['kozhikode-wedding-centre']->halls->firstWhere('name', 'Pearl Hall');
        $seaBreeze = $venues['calicut-beach-convention-centre']->halls->firstWhere('name', 'Sea Breeze Hall');
        foreach ([$grand, $pearl, $seaBreeze] as $h) {
            Booking::query()->where('hall_id', $h->id)->whereDate('event_date', $feb15->toDateString())->each(function (Booking $b) {
                $b->payments()->delete();
                $b->events()->delete();
                $b->communications()->delete();
                $b->delete();
            });
            unset($this->usedSlots[$h->id.'|'.$feb15->toDateString()]);
        }
        // Grand Mandapam: morning taken → evening still free. Sea Breeze: evening taken. Pearl Hall: fully free.
        $makeBooking($grand, $customers[$malabar->id][3], $feb15, 'morning', BookingStatus::Confirmed, ['guests' => 900]);
        $makeBooking($seaBreeze, $customers[$malabar->id][7], $feb15, 'evening', BookingStatus::Confirmed, ['guests' => 550]);
        $makeBooking($pearl, $customers[$malabar->id][11], $feb15, 'evening', BookingStatus::Requested, ['guests' => 420]);

        // ── The portal customer's own bookings ──
        $wedding = $now->copy()->addDays(54);
        while (! in_array($wedding->dayOfWeek, [0, 6], true)) {
            $wedding->addDay();
        }
        $kochiBallroom = $venues['kochi-grand-wedding-hall']->halls->firstWhere('name', 'Crystal Ballroom');
        $this->usedSlots[$kochiBallroom->id.'|'.$wedding->toDateString()] = [];
        Booking::query()->where('hall_id', $kochiBallroom->id)->whereDate('event_date', $wedding->toDateString())->each(fn ($b) => tap($b, fn ($b) => [$b->payments()->delete(), $b->events()->delete(), $b->communications()->delete()])->delete());
        $types = $eventTypes[$malabar->id];
        $makeBooking($kochiBallroom, $anjali, $wedding, 'morning', BookingStatus::Confirmed, ['guests' => 750, 'event_type' => $types[0], 'package' => $packages[$kochiBallroom->venue_id][1]]);
        $engagement = $wedding->copy()->subDays(21);
        $rose = $venues['kozhikode-wedding-centre']->halls->firstWhere('name', 'Rose Room');
        Booking::query()->where('hall_id', $rose->id)->whereDate('event_date', $engagement->toDateString())->each(fn ($b) => tap($b, fn ($b) => [$b->payments()->delete(), $b->events()->delete(), $b->communications()->delete()])->delete());
        unset($this->usedSlots[$rose->id.'|'.$engagement->toDateString()]);
        $makeBooking($rose, $anjali, $engagement, 'evening', BookingStatus::Tentative, ['guests' => 120, 'event_type' => $types[2]]);

        // ───────────────────────── Enquiries ─────────────────────────
        $messages = [
            'Looking for a hall for our daughter’s wedding. Need sadya for around the guest count mentioned.',
            'Can we do a site visit this weekend? Interested in the evening slot.',
            'Do you allow outside caterers and decorators?',
            'Need a quote for reception with Malabar biryani.',
            'Is there accommodation nearby for 40 guests?',
            'Interested in an engagement + wedding combo package.',
        ];
        foreach ($venues as $venue) {
            $team = $staffByOrg[$venue->organization_id];
            for ($i = 0; $i < 7; $i++) {
                $customer = $customers[$venue->organization_id][mt_rand(0, 41)];
                $status = [EnquiryStatus::New, EnquiryStatus::New, EnquiryStatus::Contacted, EnquiryStatus::Contacted, EnquiryStatus::Lost, EnquiryStatus::New][mt_rand(0, 5)];
                $hall = mt_rand(0, 1) ? $venue->halls[mt_rand(0, $venue->halls->count() - 1)] : null;
                $created = now()->subHours(mt_rand(2, 24 * 20));
                $enquiry = new Enquiry([
                    'hall_id' => $hall?->id, 'customer_id' => $customer->id,
                    'event_type_id' => $eventTypes[$venue->organization_id][mt_rand(0, 3)]->id,
                    'assigned_to' => $status === EnquiryStatus::New ? null : $team[mt_rand(0, count($team) - 1)]->id,
                    'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone,
                    'event_date' => now()->addDays(mt_rand(20, 240))->toDateString(),
                    'guests' => mt_rand(15, 90) * 10, 'message' => $messages[mt_rand(0, count($messages) - 1)],
                    'source' => ['website', 'website', 'phone', 'walk_in', 'referral'][mt_rand(0, 4)], 'status' => $status,
                    'follow_up_at' => $status === EnquiryStatus::Contacted ? now()->addDays(mt_rand(1, 6))->setTime(11, 0) : null,
                ]);
                $enquiry->organization_id = $venue->organization_id;
                $enquiry->venue_id = $venue->id;
                $enquiry->created_at = $created;
                $enquiry->updated_at = $created;
                $enquiry->save();

                if ($status !== EnquiryStatus::New) {
                    $c = new Communication(['venue_id' => $venue->id, 'customer_id' => $customer->id, 'enquiry_id' => $enquiry->id, 'user_id' => $enquiry->assigned_to,
                        'channel' => ['call', 'whatsapp'][mt_rand(0, 1)], 'direction' => 'outbound',
                        'body' => ['Called and shared hall options and package rates.', 'Sent brochure and price list on WhatsApp.', 'Customer will visit on Saturday at 11 AM.'][mt_rand(0, 2)]]);
                    $c->organization_id = $venue->organization_id;
                    $c->created_at = $created->copy()->addHours(3);
                    $c->save();
                }
            }
        }

        // ───────────────────────── Blocked dates ─────────────────────────
        $maint = now()->addDays(17)->startOfDay();
        $this->block($venues['kozhikode-wedding-centre'], $venues['kozhikode-wedding-centre']->halls->firstWhere('name', 'Garden Lawn'), $maint, $maint->copy()->addDay()->endOfDay(), 'Lawn re-turfing');
        $closed = now()->addDays(33)->startOfDay();
        $this->block($venues['wayanad-lake-view-resort'], null, $closed, $closed->copy()->endOfDay(), 'Resort private event');
        $this->block($venues['kochi-grand-wedding-hall'], $venues['kochi-grand-wedding-hall']->halls->firstWhere('name', 'Marine Deck'), now()->addDays(9)->startOfDay(), now()->addDays(9)->endOfDay(), 'Deck maintenance');
    }

    private function seedActivity(Booking $booking, User $actor): void
    {
        $log = function (string $channel, string $direction, string $body, Carbon $at, ?int $userId) use ($booking) {
            $c = new Communication(['venue_id' => $booking->venue_id, 'customer_id' => $booking->customer_id, 'booking_id' => $booking->id,
                'user_id' => $userId, 'channel' => $channel, 'direction' => $direction, 'body' => $body]);
            $c->organization_id = $booking->organization_id;
            $c->created_at = $at;
            $c->updated_at = $at;
            $c->save();
        };

        $log('system', 'internal', 'Booking created as '.($booking->status === BookingStatus::Requested ? 'Requested' : 'Tentative hold').'.', $booking->created_at, $booking->created_by);

        if (in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Completed], true)) {
            $log('call', 'outbound', 'Confirmed date and session with the family; shared advance payment details.', $booking->confirmed_at->copy()->subHours(2), $actor->id);
            $log('system', 'internal', 'Status changed to Confirmed.', $booking->confirmed_at, $actor->id);

            $total = (float) $booking->total;
            $advanceAt = $booking->confirmed_at->copy()->addHours(5);
            $this->pay($booking, round($total * 0.3, -2), 'advance', $advanceAt, $actor);

            $daysToEvent = now()->diffInDays($booking->start_at, false);
            if ($booking->status === BookingStatus::Completed) {
                $this->pay($booking, round($total * 0.4, -2), 'installment', $booking->start_at->copy()->subDays(20), $actor);
                $remaining = $total - round($total * 0.3, -2) - round($total * 0.4, -2);
                if (mt_rand(0, 100) < 88) {
                    $this->pay($booking, $remaining, 'final', $booking->start_at->copy()->subDays(2), $actor);
                }
                $log('whatsapp', 'outbound', 'Thank-you message and feedback form sent.', $booking->end_at->copy()->addDay(), $actor->id);
            } elseif ($daysToEvent < 30 && mt_rand(0, 100) < 70) {
                $this->pay($booking, round($total * 0.4, -2), 'installment', now()->subDays(mt_rand(1, 10)), $actor);
            }

            if (mt_rand(0, 100) < 55 || $booking->customer?->user_id) {
                $day = $booking->event_date->copy();
                $items = $booking->session === 'evening'
                    ? [['Guest arrival & welcome drinks', '16:30', '17:30'], ['Reception on stage', '17:30', '20:00'], ['Dinner', '19:30', '21:30']]
                    : [['Bride & groom arrival', '09:30', null], ['Muhurtham', '10:30', '11:15'], ['Kerala sadya', '12:00', '14:00']];
                foreach ($items as [$title, $s, $e]) {
                    $ev = new Event(['booking_id' => $booking->id, 'title' => $title, 'start_at' => $day->copy()->setTimeFromTimeString($s),
                        'end_at' => $e ? $day->copy()->setTimeFromTimeString($e) : null, 'coordinator' => $actor->name,
                        'status' => $booking->status === BookingStatus::Completed ? 'done' : 'planned']);
                    $ev->organization_id = $booking->organization_id;
                    $ev->venue_id = $booking->venue_id;
                    $ev->save();
                }
            }
        }

        if ($booking->status === BookingStatus::Cancelled) {
            $log('system', 'internal', 'Status changed to Cancelled. Reason: '.$booking->cancellation_reason, $booking->cancelled_at ?? now(), $actor->id);
        }
    }

    private function pay(Booking $booking, float $amount, string $type, Carbon $at, User $actor): void
    {
        if ($amount <= 0) {
            return;
        }
        if ($at->isFuture()) {
            $at = now()->subHours(mt_rand(2, 48));
        }
        $p = new Payment(['booking_id' => $booking->id, 'amount' => $amount, 'type' => $type,
            'method' => ['upi', 'upi', 'bank_transfer', 'cash', 'card'][mt_rand(0, 4)],
            'reference' => 'UTR'.mt_rand(100000000, 999999999), 'paid_at' => $at, 'recorded_by' => $actor->id]);
        $p->organization_id = $booking->organization_id;
        $p->venue_id = $booking->venue_id;
        $p->save();
    }

    private function block(Venue $venue, ?Hall $hall, Carbon $from, Carbon $to, string $reason): void
    {
        $b = new BlockedDate(['hall_id' => $hall?->id, 'starts_at' => $from, 'ends_at' => $to, 'reason' => $reason]);
        $b->organization_id = $venue->organization_id;
        $b->venue_id = $venue->id;
        $b->save();
    }
}
