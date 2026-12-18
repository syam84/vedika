# Vedika — Multi-organization, multi-venue wedding booking platform

This document answers the six "before any code" questions from the requirement:
architecture, ER diagram, model relationships, authorization, conflict prevention
and the public booking workflow.

---

## 1. Multi-organization database architecture

**Tenancy model:** one shared database, every owned row carries `organization_id`.
An *organization* is a venue-management company (the future SaaS tenant).

```
Organization (tenant boundary)
└── Venue            (organization_id)
    └── Hall         (organization_id, venue_id)
        └── Booking  (organization_id, venue_id, hall_id, customer_id, event_type_id, package_id)
            ├── Event    (run-sheet items: muhurtham, sadya, reception …)
            └── Payment  (advance / installment / final / refund)
```

Supporting tables: `users` (+ `organization_id`, `role`), `venue_user` (staff ↔ venue
assignment), `customers` (per organization), `event_types` (per organization),
`packages` (per venue), `enquiries`, `communications` (client communication log),
`blocked_dates` (per venue or per hall), `venue_images`, `hall_images`.

### Integrity is enforced by the database, not only by PHP

| Rule | How |
|---|---|
| A hall's organization = its venue's organization | `halls (venue_id, organization_id) → venues (id, organization_id)` composite FK |
| A booking's venue belongs to the booking's organization | `bookings (venue_id, organization_id) → venues (id, organization_id)` |
| A booking's hall belongs to the booking's venue | `bookings (hall_id, venue_id) → halls (id, venue_id)` |
| Same for packages, events, payments, enquiries, blocked dates | composite FK to `venues (id, organization_id)` |
| Unique public URL per venue | `venues.slug` UNIQUE |
| Unique hall slug inside a venue | `halls (venue_id, slug)` UNIQUE |
| One customer record per email per company | `customers (organization_id, email)` UNIQUE |
| Fast conflict lookups | `bookings (hall_id, status, block_start_at, block_end_at)` |
| Fast dashboards | `bookings (organization_id, venue_id, event_date)`, `payments (organization_id, venue_id, paid_at)` |

Even a bug that tries to save a Venue-A booking against a Venue-B hall is rejected
by the database.

## 2. ER diagram

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ VENUES : owns
    ORGANIZATIONS ||--o{ USERS : employs
    ORGANIZATIONS ||--o{ CUSTOMERS : has
    ORGANIZATIONS ||--o{ EVENT_TYPES : defines
    VENUES ||--o{ HALLS : contains
    VENUES ||--o{ VENUE_IMAGES : gallery
    VENUES ||--o{ PACKAGES : offers
    VENUES ||--o{ BLOCKED_DATES : blocks
    VENUES }o--o{ USERS : "venue_user (assigned staff)"
    HALLS ||--o{ HALL_IMAGES : gallery
    HALLS ||--o{ BOOKINGS : "is reserved by"
    HALLS ||--o{ BLOCKED_DATES : blocks
    CUSTOMERS ||--o{ BOOKINGS : makes
    CUSTOMERS ||--o{ ENQUIRIES : sends
    USERS ||--o{ CUSTOMERS : "portal login (optional)"
    EVENT_TYPES ||--o{ BOOKINGS : classifies
    PACKAGES ||--o{ BOOKINGS : "selected in"
    BOOKINGS ||--o{ EVENTS : "run sheet"
    BOOKINGS ||--o{ PAYMENTS : "paid by"
    BOOKINGS ||--o{ COMMUNICATIONS : log
    ENQUIRIES ||--o| BOOKINGS : "converts to"
    ENQUIRIES ||--o{ COMMUNICATIONS : log

    ORGANIZATIONS { bigint id PK  string name  string slug UK  string registration_number  string status  json settings }
    VENUES { bigint id PK  bigint organization_id FK  string slug UK  string city  decimal latitude  decimal longitude  json operating_hours  json settings  string status }
    HALLS { bigint id PK  bigint organization_id FK  bigint venue_id FK  string slug  int max_capacity  int min_guests  string space_type  decimal base_price  string pricing_type  int setup_minutes  int cleanup_minutes  json booking_rules }
    BOOKINGS { bigint id PK  string reference UK  bigint organization_id FK  bigint venue_id FK  bigint hall_id FK  bigint customer_id FK  bigint event_type_id FK  bigint package_id FK  string status  datetime start_at  datetime end_at  datetime block_start_at  datetime block_end_at  datetime hold_expires_at  decimal total }
    EVENTS { bigint id PK  bigint booking_id FK  string title  datetime start_at }
    PAYMENTS { bigint id PK  bigint booking_id FK  decimal amount  string type  string method  datetime paid_at }
    USERS { bigint id PK  bigint organization_id FK  string role }
    CUSTOMERS { bigint id PK  bigint organization_id FK  bigint user_id FK  string email }
```

## 3. Eloquent relationships

| Model | Relationships |
|---|---|
| `Organization` | hasMany `venues`, `halls`, `users`, `customers`, `bookings`, `eventTypes` |
| `Venue` | belongsTo `organization`; hasMany `halls`, `images`, `packages`, `blockedDates`, `bookings`, `enquiries`; belongsToMany `staff` (users) |
| `Hall` | belongsTo `organization`, `venue`; hasMany `images`, `bookings`, `blockedDates` |
| `Booking` | belongsTo `organization`, `venue`, `hall`, `customer`, `eventType`, `package`, `creator`, `confirmer`; hasMany `events`, `payments`, `communications`; hasOne `enquiry` |
| `Customer` | belongsTo `organization`, `user`; hasMany `bookings`, `enquiries`, `communications` |
| `User` | belongsTo `organization`; belongsToMany `venues`; hasMany `customerProfiles` |
| `Event`, `Payment`, `Package`, `BlockedDate`, `Enquiry`, `Communication` | belongsTo `organization`, `venue` (+ their parent) |

Two traits carry the isolation logic:

* **`BelongsToOrganization`** — global scope `where organization_id = <tenant>` whenever a
  tenant is active; fills `organization_id` on create and refuses a different one;
  makes `organization_id` immutable.
* **`ScopedToVenue`** — on create, verifies the venue belongs to the same organization;
  `visibleTo($user)` limits rows to the user's accessible venues;
  `inSelectedVenue()` applies the admin venue selector.

## 4. Organization-level and venue-level authorization

**Where the tenant comes from.** `App\Support\TenantContext` resolves the organization
from the *authenticated staff user* on `/admin/*` routes (or is set explicitly in
jobs/tests). `organization_id` and `venue_id` sent by the browser are never trusted:
controllers set ownership from the parent record (`$hall->organization_id`,
`$hall->venue_id`), and any venue filter is re-checked with `canAccessVenue()`.

**Layer 1 — organization:** global scope on every tenant model. A record of another
company is simply not found (route-model binding returns 404).

**Layer 2 — venue:** `User::accessibleVenueIds()` — org admins get every venue in their
organization; other staff get only `venue_user` assignments. Every list uses
`->visibleTo($user)`; every single record goes through a Policy.

**Layer 3 — role (Laravel Policies):**

| Ability | Org admin | Venue manager | Booking staff | Receptionist | Customer |
|---|---|---|---|---|---|
| See venues | all | assigned | assigned | assigned | public pages only |
| Create venue / (de)activate / assign staff | ✓ | – | – | – | – |
| Edit venue, halls, packages, blocked dates | ✓ | assigned | – | – | – |
| Register enquiries | ✓ | ✓ | ✓ | ✓ | via website |
| Create bookings | ✓ | ✓ | ✓ | tentative only | request only |
| Confirm / hold / edit booking | ✓ | ✓ | ✓ | – | – |
| Cancel, discount, record payments | ✓ | ✓ | – | – | – |
| Users & organization settings | ✓ | – | – | – | – |
| Consolidated reports | ✓ | own venues | – | – | – |
| Own bookings portal | – | – | – | – | ✓ |

Policies: `VenuePolicy`, `HallPolicy`, `BookingPolicy`, `EnquiryPolicy`,
`CustomerPolicy`, `UserPolicy`, `OrganizationPolicy` (auto-discovered).
Frontend hiding of buttons is cosmetic; the server enforces every rule.

**Venue selector.** The admin top bar lets users pick "All venues" or one venue. The
choice is stored in the session but re-validated against `accessibleVenueIds()` on
every request by the `AdminContext` middleware.

## 5. How booking conflicts are prevented

1. **Per-hall keys.** Availability is always computed for one `hall_id`. Hall A1 never
   blocks Hall A2; Venue A never blocks Venue B. Venue-wide closures use
   `blocked_dates` with `hall_id = NULL`.
2. **Buffers.** Each booking stores `block_start_at = start − setup_minutes` and
   `block_end_at = end + cleanup_minutes`. Two bookings conflict when their *buffered*
   windows overlap: `existing.block_start < new.block_end AND existing.block_end > new.block_start`.
3. **Which statuses block.** `confirmed`, and `tentative` while `hold_expires_at` is in
   the future. Customer `requested` bookings don't hold the slot (several couples can
   request the same date); the first one confirmed wins.
4. **Transaction + lock.** `BookingService` wraps create / reschedule / hold / confirm in
   `DB::transaction(…, 3)`, takes `SELECT … FOR UPDATE` on the **hall row**, then re-runs
   the overlap check inside the lock. Two staff confirming the same hall at the same
   moment are serialized; the second gets a clear conflict message. Bookings for other
   halls are never blocked by that lock.
5. **Indexes.** `bookings_hall_availability_idx (hall_id, status, block_start_at, block_end_at)`
   keeps the check fast.

> PostgreSQL option for later: an exclusion constraint on
> `tsrange(block_start_at, block_end_at)` per `hall_id` for blocking statuses adds a
> database-level guarantee on top of the lock.

## 6. Public booking workflow

```
Home search (location · date · guests · indoor/outdoor)
   → /venues?location=Kozhikode&date=2027-02-15&guests=500&type=indoor
       VenueSearch: active venues of active organizations → halls that fit the
       guest count and type → per-session availability on that date
   → /venues/{venue-slug}            gallery, hall comparison, packages, enquiry form
   → /venues/{venue-slug}/halls/{hall-slug}
        date picker → GET …/availability (JSON: morning/evening/full-day status only)
        choose free session → name, phone, email, guests, occasion, package
   → POST …/request
        validate (capacity, notice, package belongs to venue, event type belongs to org)
        resolve customer inside that organization
        BookingService::create(status = requested)  ← re-checks availability
   → signed confirmation page with reference, venue + hall named explicitly
Staff: Dashboard "Needs a reply" → Place hold / Confirm (locked re-check) → record
advance → run sheet → communication log → completed.
```

## Phase plan

1. **Foundation (this build)** — schema, tenancy, roles, booking engine, public site,
   admin, calendars, dashboards, demo data, tests.
2. Online advance payment (Razorpay), invoices / receipts PDF, WhatsApp templates.
3. Reports export (Excel/PDF), staff activity audit trail, SMS reminders.
4. SaaS: organization sign-up, subscription plans, per-organization branding and
   custom domains, platform super-admin.
