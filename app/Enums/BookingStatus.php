<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Requested = 'requested';   // submitted by a customer, not holding the slot yet
    case Tentative = 'tentative';   // slot held until hold_expires_at
    case Confirmed = 'confirmed';   // slot locked
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Tentative => 'Tentative hold',
            self::Confirmed => 'Confirmed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Requested => 'bg-accent-100 text-accent-800 ring-accent-200',
            self::Tentative => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::Confirmed => 'bg-brand-100 text-brand-800 ring-brand-200',
            self::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Cancelled => 'bg-slate-100 text-slate-500 ring-slate-200',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => '#f5bd0f',
            self::Tentative => '#fb923c',
            self::Confirmed => '#0e96e0',
            self::Completed => '#10b981',
            self::Cancelled => '#94a3b8',
        };
    }

    public function blocksAvailability(): bool
    {
        return in_array($this, [self::Tentative, self::Confirmed], true);
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
