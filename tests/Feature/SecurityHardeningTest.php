<?php

declare(strict_types=1);

use App\Models\Page;

it('sends hardened security headers on storefront responses', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
        ->assertHeader('Content-Security-Policy-Report-Only');
});

it('sanitizes rich-text HTML on published CMS pages', function (): void {
    Page::query()->create([
        'title' => 'Security Test Page',
        'slug' => 'security-test-page',
        'content' => '<p>Trusted copy</p><script>window.pwned=1;</script><a href="javascript:void(0)">Link</a>',
        'is_published' => true,
    ]);

    $response = $this->get('/pages/security-test-page');
    $response->assertOk();

    $content = $response->getContent();
    expect($content)
        ->toContain('Trusted copy')
        ->not->toContain('window.pwned')
        ->not->toContain('javascript:void(0)');
});

it('throttles repeated coupon validation attempts', function (): void {
    for ($i = 0; $i < 15; $i++) {
        $this->post('/basket/coupon', ['code' => 'INVALID'.$i]);
    }

    $this->post('/basket/coupon', ['code' => 'INVALID16'])
        ->assertStatus(429);
});

it('reports healthy database and cache status via the v1 health endpoint', function (): void {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'checks' => [
                'database' => true,
                'cache' => true,
            ],
        ]);
});
