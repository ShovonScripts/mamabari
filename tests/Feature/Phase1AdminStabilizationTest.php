<?php

declare(strict_types=1);

use App\Enums\InventoryMovementReason;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Filament\Resources\InventoryMovements\InventoryMovementResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShippingSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

it('enforces RBAC policies and page access across staff roles and customers', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create(['is_active' => true]);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $support = User::factory()->create(['is_active' => true]);
    $support->assignRole(UserRole::Support->value);

    $customer = User::factory()->create(['is_active' => true]);
    $customer->assignRole(UserRole::Customer->value);

    // Support can access orders, reviews, contact messages, and returns
    $this->actingAs($support)->get('/admin/orders')->assertOk();
    $this->actingAs($support)->get('/admin/contact-messages')->assertOk();
    $this->actingAs($support)->get('/admin/order-returns')->assertOk();
    $this->actingAs($support)->get('/admin/reviews')->assertOk();

    // Support CANNOT access settings, reports, banners, pages, or user management create
    $this->actingAs($support)->get('/admin/notification-settings')->assertForbidden();
    $this->actingAs($support)->get('/admin/reports')->assertForbidden();
    $this->actingAs($support)->get('/admin/seo-manager')->assertForbidden();
    $this->actingAs($support)->get('/admin/banners')->assertForbidden();
    $this->actingAs($support)->get('/admin/pages')->assertForbidden();
    $this->actingAs($support)->get('/admin/users/create')->assertForbidden();

    // Super Admin can access all of them + User creation
    $this->actingAs($superAdmin)->get('/admin/users/create')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/banners')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/notification-settings')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/reports')->assertOk();

    // Customer cannot access admin panel
    $this->actingAs($customer)->get('/admin')->assertForbidden();

    // 2FA secrets are hidden from serialization
    expect($superAdmin->getHidden())
        ->toContain('app_authentication_secret')
        ->toContain('app_authentication_recovery_codes');
});

it('allows staff with manage_orders permission to view checkout status endpoint', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $support = User::factory()->create(['is_active' => true]);
    $support->assignRole(UserRole::Support->value);

    $customer = User::factory()->create(['is_active' => true]);
    $stranger = User::factory()->create(['is_active' => true]);

    $order = Order::query()->create([
        'number' => 'MB-2026-888001',
        'user_id' => $customer->id,
        'email' => $customer->email,
        'status' => OrderStatus::Paid,
        'payment_status' => PaymentStatus::Succeeded,
        'subtotal_pence' => 5000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 833,
        'total_pence' => 5000,
        'placed_at' => now(),
    ]);

    $this->actingAs($support)->getJson("/checkout/status/{$order->number}")->assertOk();
    $this->actingAs($customer)->getJson("/checkout/status/{$order->number}")->assertOk();
    $this->actingAs($stranger)->getJson("/checkout/status/{$order->number}")->assertForbidden();
});

it('keeps InventoryMovementResource read-only and OrderResource non-creatable', function (): void {
    expect(InventoryMovementResource::canCreate())->toBeFalse()
        ->and(OrderResource::canCreate())->toBeFalse();
});

it('validates order status transitions, records history, stamps shipment delivery, and releases stock idempotently', function (): void {
    Mail::fake();
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create(['stock_quantity' => 10, 'status' => ProductStatus::Active]);
    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $cart = app(CartService::class)->resolveCart(null, 'transition-test');
    app(CartService::class)->addItem($cart, $product, null, 2);

    $orderService = app(OrderService::class);
    $order = $orderService->createFromCart($cart, $method, [
        'email' => 'buyer@example.co.uk',
        'shipping_address' => [
            'full_name' => 'Buyer Name',
            'line_1' => '14 Brick Lane',
            'city' => 'London',
            'postcode' => 'E1 6RF',
        ],
    ]);

    expect($product->fresh()?->stock_quantity)->toBe(8);

    // Invalid jump: AwaitingPayment -> Delivered must fail
    expect(fn () => $orderService->transitionStatus($order, OrderStatus::Delivered))
        ->toThrow(RuntimeException::class);

    // Valid flow: AwaitingPayment -> Confirmed -> Processing -> Packed -> Shipped -> Delivered
    $orderService->transitionStatus($order, OrderStatus::Confirmed, null, 'Confirmed by phone');
    $orderService->transitionStatus($order->fresh(), OrderStatus::Processing);
    $orderService->transitionStatus($order->fresh(), OrderStatus::Packed);
    $shipment = $orderService->createShipment($order->fresh(), 'Royal Mail Tracked 48', 'RM999GB', null);
    $orderService->transitionStatus($order->fresh(), OrderStatus::Delivered, null, 'Signed for');

    expect($order->fresh()?->status)->toBe(OrderStatus::Delivered)
        ->and($shipment->fresh()?->delivered_at)->not->toBeNull()
        ->and($order->statusHistories()->count())->toBeGreaterThanOrEqual(5);

    // Calling cancel on a cancelled order is idempotent and does not double-restock
    $unpaidCart = app(CartService::class)->resolveCart(null, 'cancel-idempotent');
    app(CartService::class)->addItem($unpaidCart, $product->fresh(), null, 3);
    $unpaid = $orderService->createFromCart($unpaidCart, $method, [
        'email' => 'guest2@example.co.uk',
        'shipping_address' => [
            'full_name' => 'Guest Two',
            'line_1' => '10 Downing Street',
            'city' => 'London',
            'postcode' => 'SW1A 2AA',
        ],
    ]);
    expect($product->fresh()?->stock_quantity)->toBe(5);

    $orderService->cancel($unpaid, null, 'First cancel');
    $orderService->cancel($unpaid->fresh(), null, 'Duplicate cancel');

    expect($product->fresh()?->stock_quantity)->toBe(8)
        ->and(InventoryMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $unpaid->id)
            ->where('reason', InventoryMovementReason::ReservationRelease->value)
            ->count())->toBe(1);
});

it('cancels expired unpaid orders and prunes stale guest carts safely', function (): void {
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create(['stock_quantity' => 10, 'status' => ProductStatus::Active]);
    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $cart = app(CartService::class)->resolveCart(null, 'abandoned-order-cart');
    app(CartService::class)->addItem($cart, $product, null, 2);

    $orderService = app(OrderService::class);
    $expiredOrder = $orderService->createFromCart($cart, $method, [
        'email' => 'expired@example.co.uk',
        'shipping_address' => [
            'full_name' => 'Expired Buyer',
            'line_1' => '14 Brick Lane',
            'city' => 'London',
            'postcode' => 'E1 6RF',
        ],
    ]);
    $expiredOrder->update(['placed_at' => now()->subHours(2)]);

    $paidOrder = Order::query()->create([
        'number' => 'MB-2026-888099',
        'email' => 'paid@example.co.uk',
        'status' => OrderStatus::Paid,
        'payment_status' => PaymentStatus::Succeeded,
        'subtotal_pence' => 5000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 833,
        'total_pence' => 5000,
        'placed_at' => now()->subHours(5),
    ]);

    // Stale guest cart (should be deleted)
    $staleGuestCart = Cart::query()->create([
        'session_token' => 'stale-guest-xyz',
        'expires_at' => now()->subDay(),
    ]);

    // Active user cart (MUST be preserved)
    $user = User::factory()->create();
    $activeUserCart = Cart::query()->create([
        'user_id' => $user->id,
        'expires_at' => now()->addDays(10),
    ]);

    expect($product->fresh()?->stock_quantity)->toBe(8);

    Artisan::call('mamabari:cleanup-abandoned', ['--order-minutes' => 60, '--cart-days' => 14]);

    expect($expiredOrder->fresh()?->status)->toBe(OrderStatus::Cancelled)
        ->and($paidOrder->fresh()?->status)->toBe(OrderStatus::Paid)
        ->and($product->fresh()?->stock_quantity)->toBe(10)
        ->and(Cart::query()->find($staleGuestCart->id))->toBeNull()
        ->and(Cart::query()->find($activeUserCart->id))->not->toBeNull();
});
