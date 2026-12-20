<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderShippedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentSession;
use App\Services\Payment\RefundResult;
use Database\Seeders\ShippingSeeder;
use Illuminate\Support\Facades\Mail;

it('creates an order at checkout, reserves stock, marks paid, ships, and refunds', function (): void {
    Mail::fake();
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create([
        'base_price_pence' => 4500,
        'stock_quantity' => 10,
        'status' => ProductStatus::Active,
    ]);

    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    // Fake PaymentGateway so no real Stripe API call is made
    $fakeGateway = Mockery::mock(PaymentGateway::class);
    $fakeGateway->shouldReceive('createPayment')->once()->andReturnUsing(function (Order $order): PaymentSession {
        Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'stripe',
            'provider_payment_id' => 'pi_test_123456',
            'status' => PaymentStatus::Pending,
            'amount_pence' => $order->total_pence,
            'currency' => 'GBP',
        ]);

        return new PaymentSession('pi_test_123456', 'pi_test_123456_secret', $order->total_pence);
    });
    $fakeGateway->shouldReceive('refund')->once()->andReturn(new RefundResult('re_test_999', 'succeeded', 1000));
    app()->instance(PaymentGateway::class, $fakeGateway);

    $customer = User::factory()->create();

    $this->actingAs($customer)->post('/basket/items', [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $response = $this->actingAs($customer)->postJson('/checkout', [
        'email' => $customer->email,
        'shipping_method_id' => $method->id,
        'shipping_address' => [
            'full_name' => 'Tariq Hasan',
            'line_1' => '14 Brick Lane',
            'city' => 'London',
            'postcode' => 'e1 6rf',
        ],
        'accept_terms' => true,
        'total_pence' => 1, // Tampered client price MUST be ignored
    ]);

    $response->assertCreated();
    $orderNumber = (string) $response->json('order_number');

    $order = Order::query()->where('number', $orderNumber)->firstOrFail();

    // 2 x £45 = £90 -> free shipping (>= £60) -> total £90 (9000p), stock decremented 10 -> 8
    expect($order->total_pence)->toBe(9000)
        ->and($product->fresh()?->stock_quantity)->toBe(8)
        ->and($order->status)->toBe(OrderStatus::AwaitingPayment);

    // Mark paid (as Stripe webhook would) -> generates invoice & queues confirmation email
    $payment = $order->payments()->firstOrFail();
    $payment->update(['status' => PaymentStatus::Succeeded, 'paid_at' => now()]);

    $orderService = app(OrderService::class);
    $orderService->markPaid($order);

    expect($order->fresh()?->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()?->invoice)->not->toBeNull();
    Mail::assertQueued(OrderConfirmationMail::class);

    // Dispatch shipment -> queues shipped email
    $orderService->createShipment($order->fresh(), 'Royal Mail Tracked 48', 'RM123456789GB', null);
    expect($order->fresh()?->status)->toBe(OrderStatus::Shipped);
    Mail::assertQueued(OrderShippedMail::class);

    // Partial refund £10 -> updates payment status to partially_refunded
    $orderService->issueRefund($order->fresh(), 1000, 'Partial goodwill refund');
    expect($order->fresh()?->payment_status)->toBe(PaymentStatus::PartiallyRefunded);

    // IDOR check: another customer cannot view this order or download invoice
    $stranger = User::factory()->create();
    $this->actingAs($stranger)->get("/account/orders/{$order->number}")->assertForbidden();
    $this->actingAs($stranger)->get("/account/orders/{$order->number}/invoice")->assertForbidden();

    // Owner CAN view order & download invoice PDF
    $this->actingAs($customer)->get("/account/orders/{$order->number}")->assertOk();
    $this->actingAs($customer)->get("/account/orders/{$order->number}/invoice")->assertOk();

    // Guest order tracking works with order number + email
    $this->post('/track-order', [
        'order_number' => $order->number,
        'email' => $customer->email,
    ])->assertOk();
});

it('releases reserved stock when an order is cancelled', function (): void {
    $this->seed(ShippingSeeder::class);

    $product = Product::factory()->create(['stock_quantity' => 5, 'status' => ProductStatus::Active]);
    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $cart = app(CartService::class)->resolveCart(null, 'cancel-test');
    app(CartService::class)->addItem($cart, $product, null, 2);

    $orderService = app(OrderService::class);
    $order = $orderService->createFromCart($cart, $method, [
        'email' => 'guest@example.co.uk',
        'shipping_address' => [
            'full_name' => 'Guest User',
            'line_1' => '10 Downing Street',
            'city' => 'London',
            'postcode' => 'SW1A 2AA',
        ],
    ]);

    expect($product->fresh()?->stock_quantity)->toBe(3);

    $orderService->cancel($order);
    expect($product->fresh()?->stock_quantity)->toBe(5)
        ->and($order->fresh()?->status)->toBe(OrderStatus::Cancelled);
});
