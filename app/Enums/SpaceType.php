<?php

namespace App\Enums;

enum SpaceType: string
{
    case Indoor = 'indoor';
    case Outdoor = 'outdoor';
    case SemiOutdoor = 'semi_outdoor';

    public function label(): string
    {
        return match ($this) {
            self::Indoor => 'Indoor',
            self::Outdoor => 'Outdoor',
            self::SemiOutdoor => 'Semi-outdoor',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
