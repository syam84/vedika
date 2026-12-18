<?php

namespace App\Enums;

enum PricingType: string
{
    case Session = 'session';
    case Hourly = 'hourly';

    public function label(): string
    {
        return $this === self::Session ? 'Per session' : 'Hourly';
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
