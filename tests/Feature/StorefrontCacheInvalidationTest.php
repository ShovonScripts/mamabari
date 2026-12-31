<?php

declare(strict_types=1);

use App\Models\Category;
use App\Services\SettingsService;
use App\Services\StorefrontCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('memoizes settings per request so repeated reads do not hit the cache store again', function (): void {
    $settings = app(SettingsService::class);
    $settings->set('store_name', 'Mamabari', 'general');

    // Warm the cache once
    expect($settings->get('store_name'))->toBe('Mamabari');

    DB::flushQueryLog();
    DB::enableQueryLog();

    for ($i = 0; $i < 10; $i++) {
        expect($settings->get('store_name'))->toBe('Mamabari');
    }

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(0);
});

it('caches homepage and category tree data and invalidates automatically when categories change', function (): void {
    $cache = app(StorefrontCacheService::class);
    $cache->forgetAll();

    $initial = $cache->categoryTree();
    expect(Cache::has(StorefrontCacheService::CATEGORY_TREE_CACHE_KEY))->toBeTrue();

    $category = Category::query()->create([
        'name' => 'Test Heritage Category',
        'slug' => 'test-heritage-category',
        'is_active' => true,
        'sort_order' => 99,
    ]);

    // Model saved listener must have invalidated the cache
    expect(Cache::has(StorefrontCacheService::CATEGORY_TREE_CACHE_KEY))->toBeFalse();

    $updated = $cache->categoryTree();
    expect(count($updated))->toBe(count($initial) + 1);

    $category->delete();
    expect(Cache::has(StorefrontCacheService::CATEGORY_TREE_CACHE_KEY))->toBeFalse();
});
