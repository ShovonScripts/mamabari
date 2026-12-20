<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;

it('adds security headers to storefront responses', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('serves dynamic XML sitemap with active products, categories, and pages', function (): void {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'status' => ProductStatus::Active]);
    $page = Page::query()->create([
        'title' => 'Privacy Policy',
        'slug' => 'privacy-policy',
        'content' => '<p>Privacy</p>',
        'is_published' => true,
    ]);

    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml');

    $body = (string) $response->getContent();
    expect($body)->toContain("/category/{$category->slug}")
        ->toContain("/product/{$product->slug}")
        ->toContain("/pages/{$page->slug}");
});

it('serves dynamic robots.txt disallowing private routes', function (): void {
    $response = $this->get('/robots.txt')
        ->assertOk();

    $body = (string) $response->getContent();
    expect($body)->toContain('Disallow: /admin')
        ->toContain('Disallow: /checkout')
        ->toContain('Sitemap:');
});
