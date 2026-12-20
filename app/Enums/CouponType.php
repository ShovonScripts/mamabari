<?php

declare(strict_types=1);

namespace App\Enums;

enum CouponType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case FreeShipping = 'free_shipping';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage discount',
            self::Fixed => 'Fixed amount (£)',
            self::FreeShipping => 'Free UK delivery',
        };
    }
}
