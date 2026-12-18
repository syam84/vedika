<?php

namespace App\Enums;

enum UserRole: string
{
    case OrgAdmin = 'org_admin';
    case VenueManager = 'venue_manager';
    case BookingStaff = 'booking_staff';
    case Receptionist = 'receptionist';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::OrgAdmin => 'Organization admin',
            self::VenueManager => 'Venue manager',
            self::BookingStaff => 'Booking staff',
            self::Receptionist => 'Receptionist',
            self::Customer => 'Customer',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }

    /** @return array<string,string> */
    public static function staffOptions(): array
    {
        return collect(self::cases())
            ->filter(fn (self $r) => $r->isStaff())
            ->mapWithKeys(fn (self $r) => [$r->value => $r->label()])
            ->all();
    }
}
