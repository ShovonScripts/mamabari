<?php

declare(strict_types=1);

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidCouponException;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\MailConfigService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentSession;
use App\Services\ReturnService;
use Database\Seeders\ShippingSeeder;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

it('renders variable product page when variant price_pence is null without lazy loading exception', function (): void {
    $product = Product::factory()->create([
        'name' => 'Ivory Cotton Panjabi',
        'type' => ProductType::Variable,
        'base_price_pence' => 4800,
        'status' => ProductStatus::Active,
    ]);

    $size = Attribute::factory()->create(['name' => 'Size', 'is_variant_defining' => true]);
    $m = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'M']);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_pence' => null,
        'stock_quantity' => 5,
    ]);
    $variant->attributeValues()->attach($m->id);

    $this->get("/product/{$product->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Product/Show')
            ->where('product.variants.0.price_pence', 4800));
});

it('does not create empty cart rows on anonymous homepage visits', function (): void {
    $initialCount = Cart::query()->count();

    $this->get('/')->assertOk();

    expect(Cart::query()->count())->toBe($initialCount);
});

it('prevents cross-user access to checkout complete and status endpoints', function (): void {
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create([
        'base_price_pence' => 3000,
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);
    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $fakeGateway = Mockery::mock(PaymentGateway::class);
    $fakeGateway->shouldReceive('createPayment')->once()->andReturnUsing(function (Order $order): PaymentSession {
        Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'stripe',
            'provider_payment_id' => 'pi_idor_test',
            'status' => PaymentStatus::Pending,
            'amount_pence' => $order->total_pence,
            'currency' => 'GBP',
        ]);

        return new PaymentSession('pi_idor_test', 'pi_idor_secret', $order->total_pence);
    });
    app()->instance(PaymentGateway::class, $fakeGateway);

    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $this->actingAs($owner)->post('/basket/items', [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $response = $this->actingAs($owner)->postJson('/checkout', [
        'email' => $owner->email,
        'shipping_method_id' => $method->id,
        'shipping_address' => [
            'full_name' => 'Owner Name',
            'line_1' => '14 Brick Lane',
            'city' => 'London',
            'postcode' => 'E1 6RF',
        ],
        'accept_terms' => true,
    ])->assertCreated();

    $orderNumber = (string) $response->json('order_number');

    // Stranger gets 403 on both complete & status
    $this->actingAs($stranger)->get("/checkout/complete?order={$orderNumber}")->assertForbidden();
    $this->actingAs($stranger)->getJson("/checkout/status/{$orderNumber}")->assertForbidden();

    // Owner gets 200 on both
    $this->actingAs($owner)->get("/checkout/complete?order={$orderNumber}")->assertOk();
    $this->actingAs($owner)->getJson("/checkout/status/{$orderNumber}")->assertOk();
});

it('rejects checkout when shipping method does not belong to the resolved postcode zone', function (): void {
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create([
        'base_price_pence' => 3000,
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);

    $mainlandMethod = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $customer = User::factory()->create();
    $this->actingAs($customer)->post('/basket/items', [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    // BT1 5GS resolves to Northern Ireland zone, NOT UK Mainland
    $this->actingAs($customer)->postJson('/checkout', [
        'email' => $customer->email,
        'shipping_method_id' => $mainlandMethod->id,
        'shipping_address' => [
            'full_name' => 'Belfast Customer',
            'line_1' => '1 Donegall Square',
            'city' => 'Belfast',
            'postcode' => 'BT1 5GS',
        ],
        'accept_terms' => true,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('shipping_method_id');
});

it('blocks updating or deleting another users basket item', function (): void {
    $product = Product::factory()->create(['stock_quantity' => 10, 'status' => ProductStatus::Active]);
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $aliceCart = app(CartService::class)->resolveCart($alice, '');
    $item = app(CartService::class)->addItem($aliceCart, $product, null, 1);

    expect(CartItem::query()->find($item->id))->not->toBeNull();

    $this->actingAs($bob)->patch("/basket/items/{$item->id}", ['quantity' => 3])->assertForbidden();
    $this->actingAs($bob)->delete("/basket/items/{$item->id}")->assertForbidden();
});

it('rejects first_order_only coupon for users with prior paid orders', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['base_price_pence' => 5000, 'status' => ProductStatus::Active]);
    $cart = app(CartService::class)->resolveCart($user, '');
    app(CartService::class)->addItem($cart, $product, null, 1);

    $coupon = Coupon::factory()->create([
        'code' => 'FIRST10',
        'type' => CouponType::Percentage,
        'value' => 1000,
        'first_order_only' => true,
    ]);

    Order::query()->create([
        'number' => 'MB-2026-999001',
        'user_id' => $user->id,
        'email' => $user->email,
        'status' => OrderStatus::Paid,
        'payment_status' => PaymentStatus::Succeeded,
        'subtotal_pence' => 5000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 833,
        'total_pence' => 5000,
        'placed_at' => now()->subDays(5),
    ]);

    expect(fn () => app(CouponService::class)->validateForCart($coupon, $cart, $user))
        ->toThrow(InvalidCouponException::class);
});

it('guards return requests against ineligible orders and duplicates', function (): void {
    Mail::fake();
    $user = User::factory()->create();
    $returns = app(ReturnService::class);

    $unpaidOrder = Order::query()->create([
        'number' => 'MB-2026-999002',
        'user_id' => $user->id,
        'email' => $user->email,
        'status' => OrderStatus::AwaitingPayment,
        'payment_status' => PaymentStatus::Pending,
        'subtotal_pence' => 5000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 833,
        'total_pence' => 5000,
        'placed_at' => now(),
    ]);

    expect(fn () => $returns->requestReturn($unpaidOrder, $user, 'Changed mind', null, []))
        ->toThrow(RuntimeException::class);

    $paidOrder = Order::query()->create([
        'number' => 'MB-2026-999003',
        'user_id' => $user->id,
        'email' => $user->email,
        'status' => OrderStatus::Delivered,
        'payment_status' => PaymentStatus::Succeeded,
        'subtotal_pence' => 5000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 833,
        'total_pence' => 5000,
        'placed_at' => now(),
    ]);

    $returns->requestReturn($paidOrder, $user, 'Wrong size', null, []);

    expect(fn () => $returns->requestReturn($paidOrder->fresh(), $user, 'Duplicate', null, []))
        ->toThrow(RuntimeException::class);
});

it('hydrates saved phone and marketing opt-in on account dashboard', function (): void {
    $user = User::factory()->create([
        'phone' => '07700 900123',
        'marketing_opt_in' => true,
    ]);

    $this->actingAs($user)
        ->get('/account')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Account/Dashboard')
            ->where('profile.phone', '07700 900123')
            ->where('profile.marketing_opt_in', true));
});

it('encrypts smtp_password in database and decrypts when reading settings', function (): void {
    $mailService = app(MailConfigService::class);
    $mailService->saveSettings([
        'smtp_enabled' => true,
        'smtp_mailer' => 'smtp',
        'smtp_host' => 'smtp.example.co.uk',
        'smtp_port' => '587',
        'smtp_encryption' => 'tls',
        'smtp_username' => 'user@mamabari.co.uk',
        'smtp_password' => 'super-secret-smtp-password',
    ]);

    $rawRow = Setting::query()->where('key', 'smtp_password')->firstOrFail();
    expect((string) $rawRow->value)->toStartWith('enc:')
        ->and((string) $rawRow->value)->not->toContain('super-secret-smtp-password');

    $loaded = $mailService->getSettings();
    expect($loaded['smtp_password'])->toBe('super-secret-smtp-password');
});
