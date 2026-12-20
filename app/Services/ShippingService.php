<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Support\UkPostcode;

class ShippingService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function resolveZone(string $postcode): ?ShippingZone
    {
        $clean = strtoupper(trim($postcode));
        $outward = UkPostcode::isValid($clean) ? UkPostcode::outwardCode($clean) : $clean;

        $zones = ShippingZone::query()
            ->where('is_active', true)
            ->with(['postcodes', 'methods' => fn ($q) => $q->where('is_active', true)->with('rates')->orderBy('sort_order')])
            ->get();

        $bestMatch = null;
        $bestLength = 0;

        foreach ($zones as $zone) {
            foreach ($zone->postcodes as $prefixRow) {
                $prefix = strtoupper($prefixRow->postcode_prefix);
                if ($prefix !== '' && str_starts_with($outward, $prefix) && strlen($prefix) > $bestLength) {
                    $bestMatch = $zone;
                    $bestLength = strlen($prefix);
                }
            }
        }

        if ($bestMatch !== null) {
            return $bestMatch;
        }

        return $zones->firstWhere('is_default', true) ?? $zones->first();
    }

    /**
     * Quote available delivery methods for a postcode, basket subtotal, and weight.
     *
     * @return list<array{id: int, name: string, carrier_name: ?string, zone_name: string, price_pence: int, is_free: bool, estimated_min_days: int, estimated_max_days: int}>
     */
    public function quote(
        string $postcode,
        int $subtotalAfterDiscountPence,
        int $totalWeightGrams,
        bool $freeShippingCoupon = false,
    ): array {
        $zone = $this->resolveZone($postcode);
        if ($zone === null) {
            return [];
        }

        $globalThresholdSetting = $this->settings->get('free_shipping_threshold_pence', 6000);
        $globalThreshold = is_numeric($globalThresholdSetting) ? (int) $globalThresholdSetting : 6000;

        $quotes = [];

        foreach ($zone->methods as $method) {
            $pricePence = $this->calculateMethodPrice($method, $subtotalAfterDiscountPence, $totalWeightGrams, $globalThreshold, $freeShippingCoupon);
            if ($pricePence === null) {
                continue;
            }

            $quotes[] = [
                'id' => $method->id,
                'name' => $method->name,
                'carrier_name' => $method->carrier_name,
                'zone_name' => $zone->name,
                'price_pence' => $pricePence,
                'is_free' => $pricePence === 0,
                'estimated_min_days' => $method->estimated_min_days,
                'estimated_max_days' => $method->estimated_max_days,
            ];
        }

        return $quotes;
    }

    public function calculateMethodPrice(
        ShippingMethod $method,
        int $subtotalAfterDiscountPence,
        int $totalWeightGrams,
        ?int $globalThreshold = null,
        bool $freeShippingCoupon = false,
    ): ?int {
        $method->loadMissing('rates');

        if ($freeShippingCoupon && $method->sort_order <= 1) {
            return 0;
        }

        $threshold = $method->free_shipping_threshold_pence;
        if ($threshold !== null && $subtotalAfterDiscountPence >= $threshold) {
            return 0;
        }

        foreach ($method->rates as $rate) {
            if ($this->rateMatches($rate, $subtotalAfterDiscountPence, $totalWeightGrams)) {
                return $rate->price_pence;
            }
        }

        return null;
    }

    private function rateMatches(ShippingRate $rate, int $subtotalPence, int $weightGrams): bool
    {
        if ($rate->type === 'flat') {
            return true;
        }

        $metric = $rate->type === 'weight' ? $weightGrams : $subtotalPence;

        if ($metric < $rate->min_value) {
            return false;
        }

        if ($rate->max_value !== null && $metric > $rate->max_value) {
            return false;
        }

        return true;
    }
}
