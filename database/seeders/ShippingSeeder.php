<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingZonePostcode;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. UK Mainland (default)
        $mainland = ShippingZone::query()->updateOrCreate(
            ['name' => 'UK Mainland'],
            ['is_default' => true, 'is_active' => true],
        );

        $standard = ShippingMethod::query()->updateOrCreate(
            ['zone_id' => $mainland->id, 'name' => 'Standard UK Delivery'],
            [
                'provider' => 'manual',
                'carrier_name' => 'Royal Mail Tracked 48',
                'estimated_min_days' => 3,
                'estimated_max_days' => 5,
                'free_shipping_threshold_pence' => 6000,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
        ShippingRate::query()->updateOrCreate(
            ['method_id' => $standard->id, 'type' => 'flat', 'min_value' => 0],
            ['max_value' => null, 'price_pence' => 399],
        );

        $express = ShippingMethod::query()->updateOrCreate(
            ['zone_id' => $mainland->id, 'name' => 'Express UK Delivery'],
            [
                'provider' => 'manual',
                'carrier_name' => 'Royal Mail Tracked 24',
                'estimated_min_days' => 1,
                'estimated_max_days' => 2,
                'free_shipping_threshold_pence' => null,
                'is_active' => true,
                'sort_order' => 2,
            ],
        );
        ShippingRate::query()->updateOrCreate(
            ['method_id' => $express->id, 'type' => 'flat', 'min_value' => 0],
            ['max_value' => null, 'price_pence' => 699],
        );

        $nextDay = ShippingMethod::query()->updateOrCreate(
            ['zone_id' => $mainland->id, 'name' => 'Next Working Day'],
            [
                'provider' => 'manual',
                'carrier_name' => 'DPD Next Day',
                'estimated_min_days' => 1,
                'estimated_max_days' => 1,
                'free_shipping_threshold_pence' => null,
                'is_active' => true,
                'sort_order' => 3,
            ],
        );
        ShippingRate::query()->updateOrCreate(
            ['method_id' => $nextDay->id, 'type' => 'flat', 'min_value' => 0],
            ['max_value' => null, 'price_pence' => 999],
        );

        // 2. Scottish Highlands & Islands
        $highlands = ShippingZone::query()->updateOrCreate(
            ['name' => 'Scottish Highlands & Islands'],
            ['is_default' => false, 'is_active' => true],
        );

        foreach (['IV', 'HS', 'KW', 'PA', 'PH', 'ZE'] as $prefix) {
            ShippingZonePostcode::query()->updateOrCreate(
                ['zone_id' => $highlands->id, 'postcode_prefix' => $prefix],
            );
        }

        $hlStandard = ShippingMethod::query()->updateOrCreate(
            ['zone_id' => $highlands->id, 'name' => 'Highlands & Islands Standard'],
            [
                'provider' => 'manual',
                'carrier_name' => 'Royal Mail Tracked 48',
                'estimated_min_days' => 3,
                'estimated_max_days' => 6,
                'free_shipping_threshold_pence' => 8000,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
        ShippingRate::query()->updateOrCreate(
            ['method_id' => $hlStandard->id, 'type' => 'flat', 'min_value' => 0],
            ['max_value' => null, 'price_pence' => 699],
        );

        // 3. Northern Ireland
        $ni = ShippingZone::query()->updateOrCreate(
            ['name' => 'Northern Ireland'],
            ['is_default' => false, 'is_active' => true],
        );
        ShippingZonePostcode::query()->updateOrCreate(
            ['zone_id' => $ni->id, 'postcode_prefix' => 'BT'],
        );

        $niStandard = ShippingMethod::query()->updateOrCreate(
            ['zone_id' => $ni->id, 'name' => 'Northern Ireland Standard'],
            [
                'provider' => 'manual',
                'carrier_name' => 'Royal Mail Tracked 48',
                'estimated_min_days' => 3,
                'estimated_max_days' => 5,
                'free_shipping_threshold_pence' => 7500,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
        ShippingRate::query()->updateOrCreate(
            ['method_id' => $niStandard->id, 'type' => 'flat', 'min_value' => 0],
            ['max_value' => null, 'price_pence' => 599],
        );
    }
}
