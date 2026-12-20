<?php

declare(strict_types=1);

use App\Models\Banner;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the active popup banner with image and link to the storefront', function (): void {
    Banner::query()->create([
        'title' => 'Pohela Boishakh Sale',
        'subtitle' => 'Save 15% on Jamdani sarees',
        'cta_label' => 'Shop Now',
        'cta_url' => '/shop?on_sale=1',
        'image' => 'banners/boishakh.jpg',
        'placement' => 'popup',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('popupBanner.title', 'Pohela Boishakh Sale')
            ->where('popupBanner.cta_url', '/shop?on_sale=1')
            ->where('popupBanner.cta_label', 'Shop Now')
            ->where('popupBanner.image_url', fn (string $url): bool => str_contains($url, 'banners/boishakh.jpg'))
        );
});

it('does not share inactive or expired popup banners', function (): void {
    Banner::query()->create([
        'title' => 'Expired Popup',
        'image' => 'banners/expired.jpg',
        'placement' => 'popup',
        'is_active' => true,
        'ends_at' => now()->subDay(),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('popupBanner', null)
        );
});
