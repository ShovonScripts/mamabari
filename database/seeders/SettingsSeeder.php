<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Store identity
            ['key' => 'store_name', 'value' => 'Mamabari', 'group' => 'store'],
            ['key' => 'store_legal_name', 'value' => 'Mamabari Ltd', 'group' => 'store'],
            ['key' => 'store_email', 'value' => 'hello@mamabari.co.uk', 'group' => 'store'],
            ['key' => 'support_email', 'value' => 'support@mamabari.co.uk', 'group' => 'store'],
            ['key' => 'store_phone', 'value' => '+44 20 7946 0192', 'group' => 'store'],
            ['key' => 'store_address', 'value' => '14 Brick Lane, London, E1 6RF, United Kingdom', 'group' => 'store'],
            ['key' => 'company_registration_number', 'value' => '14829103', 'group' => 'store'],
            ['key' => 'vat_number', 'value' => '', 'group' => 'tax'],

            // Currency & Tax
            ['key' => 'currency', 'value' => 'GBP', 'group' => 'tax'],
            ['key' => 'prices_include_tax', 'value' => true, 'group' => 'tax'],

            // Delivery
            ['key' => 'free_shipping_threshold_pence', 'value' => 6000, 'group' => 'shipping'],
            ['key' => 'default_country_code', 'value' => 'GB', 'group' => 'shipping'],
            ['key' => 'announcement_bar_text', 'value' => 'Free UK delivery on orders over £60 · Dispatched from London', 'group' => 'storefront'],
            ['key' => 'announcement_bar_enabled', 'value' => true, 'group' => 'storefront'],

            // Social
            ['key' => 'social_instagram', 'value' => 'https://instagram.com/mamabariuk', 'group' => 'social'],
            ['key' => 'social_facebook', 'value' => 'https://facebook.com/mamabariuk', 'group' => 'social'],
        ];

        foreach ($defaults as $item) {
            Setting::query()->updateOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'group' => $item['group']],
            );
        }

        app(SettingsService::class)->forgetCache();
    }
}
