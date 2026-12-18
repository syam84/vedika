<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Converted = 'converted';
    case Lost = 'lost';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 'bg-accent-100 text-accent-800 ring-accent-200',
            self::Contacted => 'bg-brand-50 text-brand-700 ring-brand-200',
            self::Converted => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Lost => 'bg-slate-100 text-slate-500 ring-slate-200',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Contacted], true);
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
