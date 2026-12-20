<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;
use App\Models\SeoRedirect;
use App\Models\User;
use App\Services\SeoManagerService;
use Database\Seeders\RolesAndPermissionsSeeder;

it('renders the SEO Manager page and Redirects resource for super admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');

    $this->actingAs($admin)
        ->get('/admin/seo-manager')
        ->assertOk()
        ->assertSee('SEO Manager')
        ->assertSee('SEO Health Score');

    $this->actingAs($admin)
        ->get('/admin/seo-redirects')
        ->assertOk()
        ->assertSee('URL Redirects');
});

it('audits products and categories for missing SEO metadata', function (): void {
    $category = Category::factory()->create([
        'name' => 'Missing Cat Meta',
        'meta_title' => null,
        'meta_description' => null,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Good SEO Product',
        'meta_title' => 'Authentic Handwoven Jamdani Saree UK',
        'meta_description' => 'Buy an authentic handwoven Jamdani saree in emerald green, dispatched from London with free UK delivery over £60.',
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Missing Meta Product',
        'meta_title' => null,
        'meta_description' => null,
    ]);

    $audit = app(SeoManagerService::class)->audit();

    expect($audit['total_entities'])->toBe(3)
        ->and($audit['entities_with_issues'])->toBe(2)
        ->and($audit['score'])->toBe(33)
        ->and(count($audit['product_issues']))->toBe(1)
        ->and(count($audit['category_issues']))->toBe(1);
});

it('saves global SEO settings, custom robots.txt, and regenerates sitemap', function (): void {
    $service = app(SeoManagerService::class);

    $service->saveSettings([
        'seo_site_title' => 'Mamabari UK Store',
        'seo_default_description' => 'Authentic Bangladeshi heritage goods delivered across the United Kingdom.',
        'seo_google_verification' => 'google-verify-123',
        'seo_robots_txt' => "User-agent: *\nDisallow: /private-test",
        'seo_noindex_site' => false,
    ]);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /private-test');

    $this->get('/')
        ->assertOk()
        ->assertSee('google-verify-123', false)
        ->assertSee('Authentic Bangladeshi heritage goods delivered across the United Kingdom.', false);

    $service->saveSettings(['seo_noindex_site' => true]);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /');
});

it('handles 301 permanent redirects and 410 gone responses and tracks hits', function (): void {
    $redirect = SeoRedirect::query()->create([
        'source_path' => '/old-jamdani-link/',
        'target_url' => '/shop',
        'status_code' => 301,
        'is_active' => true,
    ]);

    expect($redirect->source_path)->toBe('/old-jamdani-link');

    $this->get('/old-jamdani-link')
        ->assertStatus(301)
        ->assertRedirect('/shop');

    expect($redirect->fresh()?->hits)->toBe(1);

    SeoRedirect::query()->create([
        'source_path' => '/removed-promo',
        'status_code' => 410,
        'is_active' => true,
    ]);

    $this->get('/removed-promo')->assertStatus(410);
});
