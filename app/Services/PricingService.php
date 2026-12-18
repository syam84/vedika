<?php

namespace App\Services;

use App\Enums\PricingType;
use App\Models\Hall;
use App\Models\Package;

class PricingService
{
    /** @return array{hall_amount:float,package_amount:float,discount:float,tax_amount:float,total:float,tax_rate:float} */
    public function quote(Hall $hall, BookingSlot $slot, int $guests, ?Package $package = null, float $discount = 0): array
    {
        if ($hall->pricing_type === PricingType::Hourly && (float) $hall->hourly_rate > 0) {
            $hallAmount = (float) $hall->hourly_rate * max(2, $slot->hours());
        } elseif ($slot->session === 'full_day' || $slot->hours() > 8) {
            $hallAmount = (float) $hall->base_price * $hall->fullDayMultiplier();
        } else {
            $hallAmount = (float) $hall->base_price;
        }

        $packageAmount = $package ? $package->amountFor($guests) : 0.0;
        $subtotal = $hallAmount + $packageAmount;
        $discount = min(max(0, $discount), $subtotal);
        $taxRate = $hall->organization?->taxRate() ?? 18.0;
        $tax = round(($subtotal - $discount) * $taxRate / 100, 2);

        return [
            'hall_amount' => round($hallAmount, 2),
            'package_amount' => round($packageAmount, 2),
            'discount' => round($discount, 2),
            'tax_amount' => $tax,
            'total' => round($subtotal - $discount + $tax, 2),
            'tax_rate' => $taxRate,
        ];
    }
}
