<?php

declare(strict_types=1);

use App\Enums\CouponType;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;

it('adds, updates, removes basket items and enforces stock limits', function (): void {
    $product = Product::factory()->create([
        'base_price_pence' => 2500,
        'stock_quantity' => 3,
        'status' => ProductStatus::Active,
    ]);

    $this->post('/basket/items', [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertRedirect();

    $item = CartItem::query()->firstOrFail();
    expect($item->quantity)->toBe(2);

    // Exceeding stock returns friendly error without increasing quantity
    $this->patch("/basket/items/{$item->id}", ['quantity' => 5])
        ->assertSessionHas('error');

    expect($item->fresh()?->quantity)->toBe(2);

    $this->delete("/basket/items/{$item->id}")->assertRedirect();
    expect(CartItem::query()->count())->toBe(0);
});

it('merges guest basket into user basket on login', function (): void {
    $product = Product::factory()->create([
        'base_price_pence' => 3000,
        'stock_quantity' => 10,
        'status' => ProductStatus::Active,
    ]);

    $user = User::factory()->create();
    $cartService = app(CartService::class);

    $guestCart = $cartService->resolveCart(null, 'guest-session-abc');
    $cartService->addItem($guestCart, $product, null, 2);

    $cartService->mergeGuestCart('guest-session-abc', $user);

    $userCart = Cart::query()->where('user_id', $user->id)->firstOrFail();
    expect((int) $userCart->items()->sum('quantity'))->toBe(2)
        ->and(Cart::query()->where('session_token', 'guest-session-abc')->exists())->toBeFalse();
});

it('applies and removes coupons on the basket', function (): void {
    $product = Product::factory()->create([
        'base_price_pence' => 5000,
        'stock_quantity' => 10,
        'status' => ProductStatus::Active,
    ]);

    Coupon::factory()->create([
        'code' => 'EID10',
        'type' => CouponType::Percentage,
        'value' => 1000,
    ]);

    $this->post('/basket/items', [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post('/basket/coupon', ['code' => 'eid10'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $cart = Cart::query()->firstOrFail();
    expect($cart->coupon?->code)->toBe('EID10');

    $this->delete('/basket/coupon')->assertRedirect();
    expect($cart->fresh()?->coupon_id)->toBeNull();
});

it('toggles wishlist items for authenticated users', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['status' => ProductStatus::Active]);

    $this->actingAs($user)
        ->post("/wishlist/{$product->id}")
        ->assertRedirect();

    expect($user->wishlists()->where('product_id', $product->id)->exists())->toBeTrue();

    $this->actingAs($user)->get('/wishlist')->assertOk();

    $this->actingAs($user)
        ->post("/wishlist/{$product->id}")
        ->assertRedirect();

    expect($user->wishlists()->where('product_id', $product->id)->exists())->toBeFalse();
});
