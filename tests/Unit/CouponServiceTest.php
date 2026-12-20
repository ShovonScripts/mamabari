<?php

declare(strict_types=1);

use App\Enums\CouponType;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('calculates percentage and fixed discounts with caps', function (): void {
    $product = Product::factory()->create(['base_price_pence' => 10000]);
    $cart = Cart::query()->create(['session_token' => 'test-session']);
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price_pence' => 10000]);

    $service = app(CouponService::class);

    $pct = Coupon::factory()->create([
        'type' => CouponType::Percentage,
        'value' => 2000, // 20%
        'max_discount_pence' => 1500, // capped at £15
    ]);
    expect($service->calculateDiscountPence($pct, $cart))->toBe(1500);

    $fixed = Coupon::factory()->create([
        'type' => CouponType::Fixed,
        'value' => 2500,
    ]);
    expect($service->calculateDiscountPence($fixed, $cart))->toBe(2500);
});

it('rejects expired or below-minimum-spend coupons', function (): void {
    $product = Product::factory()->create(['base_price_pence' => 2000]);
    $cart = Cart::query()->create(['session_token' => 'test-session-2']);
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price_pence' => 2000]);

    $service = app(CouponService::class);

    $expired = Coupon::factory()->create(['expires_at' => now()->subHour()]);
    expect(fn () => $service->validateForCart($expired, $cart))->toThrow(InvalidCouponException::class);

    $minSpend = Coupon::factory()->create(['min_subtotal_pence' => 5000]);
    expect(fn () => $service->validateForCart($minSpend, $cart))->toThrow(InvalidCouponException::class);
});

it('scopes category coupons to matching categories only', function (): void {
    $sarees = Category::factory()->create();
    $books = Category::factory()->create();

    $saree = Product::factory()->create(['category_id' => $sarees->id, 'base_price_pence' => 8000]);
    $book = Product::factory()->create(['category_id' => $books->id, 'base_price_pence' => 2000]);

    $cart = Cart::query()->create(['session_token' => 'test-session-3']);
    $cart->items()->create(['product_id' => $saree->id, 'quantity' => 1, 'unit_price_pence' => 8000]);
    $cart->items()->create(['product_id' => $book->id, 'quantity' => 1, 'unit_price_pence' => 2000]);

    $coupon = Coupon::factory()->create([
        'type' => CouponType::Percentage,
        'value' => 1000, // 10%
        'applies_to' => 'categories',
    ]);
    $coupon->categories()->attach($sarees->id);

    $service = app(CouponService::class);
    // 10% of £80 saree = £8 (800p), ignoring £20 book
    expect($service->calculateDiscountPence($coupon, $cart))->toBe(800);
});
