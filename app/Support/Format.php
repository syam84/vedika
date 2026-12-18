<?php

namespace App\Support;

class Format
{
    /** Indian-style currency grouping without needing ext-intl: ₹1,50,000 */
    public static function inr(float|int|string|null $amount, bool $decimals = false): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        $amount = abs($amount);

        if (! $decimals) {
            $amount = round($amount);
        }

        $integer = (string) (int) floor($amount);
        $fraction = $decimals ? '.'.str_pad((string) (int) round(($amount - floor($amount)) * 100), 2, '0', STR_PAD_LEFT) : '';

        if (strlen($integer) > 3) {
            $last3 = substr($integer, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($integer, 0, -3));
            $integer = $rest.','.$last3;
        }

        return ($negative ? '-' : '').'₹'.$integer.$fraction;
    }

    public static function number(int|float|null $value): string
    {
        $value = (string) (int) round((float) $value);
        if (strlen($value) <= 3) {
            return $value;
        }

        return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($value, 0, -3)).','.substr($value, -3);
    }
}
