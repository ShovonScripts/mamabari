<?php

declare(strict_types=1);

use App\Services\SettingsService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Cache;

it('seeds default settings and reads them via cache', function (): void {
    $this->seed(SettingsSeeder::class);

    $settings = app(SettingsService::class);

    expect($settings->get('store_name'))->toBe('Mamabari')
        ->and($settings->get('currency'))->toBe('GBP')
        ->and($settings->get('prices_include_tax'))->toBeTrue()
        ->and($settings->get('free_shipping_threshold_pence'))->toBe(6000)
        ->and($settings->get('missing_key', 'fallback'))->toBe('fallback');
});

it('updates a setting and refreshes the cache', function (): void {
    $settings = app(SettingsService::class);
    $settings->set('free_shipping_threshold_pence', 7500, 'shipping');

    expect($settings->get('free_shipping_threshold_pence'))->toBe(7500);

    // Verify cache was busted and re-populated from DB
    Cache::forget('mamabari.settings.all');
    expect($settings->get('free_shipping_threshold_pence'))->toBe(7500)
        ->and($settings->group('shipping'))->toHaveKey('free_shipping_threshold_pence', 7500);
});
