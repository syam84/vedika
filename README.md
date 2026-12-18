# Vedika — multi-venue wedding booking platform (Laravel demo)

A working demo of a **multi-organization → multi-venue → multi-hall** wedding venue
booking and management platform: public venue discovery with live availability,
booking requests, and a role-based admin with central and per-venue calendars,
dashboards, payments and a client communication log.

![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4) ![Laravel 12](https://img.shields.io/badge/Laravel-12-ff2d20) ![SQLite](https://img.shields.io/badge/DB-SQLite%20%7C%20MySQL%20%7C%20PostgreSQL-003b57)

> Demo project with fictional data (Kerala wedding venues). Not affiliated with any real venue or company.

## Features

- Public venue discovery with live Morning / Evening availability per hall
- Booking requests with transactional, row-locked double-booking prevention
- Multi-tenant: organization → venue → hall, with per-organization data isolation
- Role-based admin: organization admin, venue manager, booking staff, receptionist, customer
- Central and per-venue calendars, dashboards, payments and client communication log

Read **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)** for the schema, ER diagram,
authorization model and how double bookings are prevented.

## Run it (≈ 2 minutes)

Requirements: PHP 8.2+ (with `pdo_sqlite`), Composer.

```bash
cd ~/Projects/vedika-venues
./setup.sh
```

The script fetches the Laravel 12 skeleton around this code (without overwriting it),
creates a SQLite database, loads demo data and starts `php artisan serve`.
Open <http://127.0.0.1:8000>.

Re-seed fresh demo data any time: `php artisan migrate:fresh --seed`
Run the tests: `php artisan test`

## Demo accounts (password: `password`)

| Email | Role | Sees |
|---|---|---|
| admin@malabar.test | Organization admin | All 4 Malabar venues, consolidated reports |
| manager.kozhikode@malabar.test | Venue manager | Kozhikode Wedding Centre + Calicut Beach |
| manager.kochi@malabar.test | Venue manager | Kochi Grand Wedding Hall |
| staff@malabar.test | Booking staff | Kozhikode Wedding Centre |
| reception@malabar.test | Receptionist | Kochi (tentative holds only) |
| admin@travancore.test | Organization admin | A *separate company* — sees none of Malabar's data |
| customer@example.test | Customer | Own bookings portal |

## Screens worth capturing

1. **Home** `/` — search card; click the “Try: Kozhikode · 15 Feb · 500 guests · Indoor” chip.
2. **Search results** — matching halls with Morning / Evening availability per hall.
3. **Hall page** — pick a date, see free sessions, request booking.
4. **Admin dashboard** (admin@malabar.test) — consolidated stats, monthly trend, venue-wise revenue.
5. Switch venue in the top bar → **venue dashboard** with hall utilization.
6. **Calendar** — month/week/day, filter by venue, hall, status.
7. **Booking detail** — payments, run sheet, communication log, confirm/cancel.
8. Log in as **staff@malabar.test** — only one venue is visible (venue-level access).

## Demo-build notes

* Styling uses the Tailwind Play CDN, Alpine.js, FullCalendar 6 and Chart.js from CDNs,
  so no `npm` step is needed. For production, move Tailwind into Vite.
* Mail uses the `log` driver — booking emails are written to `storage/logs/laravel.log`.
* Venues without uploaded photos show an illustrated placeholder; upload real photos
  from *Admin → Venues & halls → (venue) → Gallery*.
* Shared database with `organization_id` isolation, ready for SaaS (see Phase plan in
  the architecture doc). Works on MySQL/PostgreSQL by changing `DB_CONNECTION`.

## Code map

```
app/Models/Concerns/BelongsToOrganization.php   tenant global scope + guards
app/Models/Concerns/ScopedToVenue.php           venue-level visibility
app/Support/TenantContext.php                   tenant + selected venue for the request
app/Http/Middleware/AdminContext.php            staff-only, sets tenant, venue selector
app/Services/AvailabilityService.php            per-hall overlap with buffers
app/Services/BookingService.php                 transactions + row locks
app/Services/VenueSearch.php                    public discovery search
app/Policies/*                                  role & venue authorization
database/seeders/DemoSeeder.php                 Kerala demo data
tests/Feature/MultiVenueBookingTest.php         conflicts & isolation tests
```

## Tech stack

Laravel 12 · PHP 8.2+ · SQLite (MySQL/PostgreSQL ready) · Blade · Tailwind CSS · Alpine.js · FullCalendar · Chart.js

## License

Released under the [MIT License](LICENSE).
