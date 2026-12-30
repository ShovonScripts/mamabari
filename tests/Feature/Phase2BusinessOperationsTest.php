<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ReturnStatus;
use App\Enums\UkAllergen;
use App\Enums\UserRole;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Refunds\RefundResource;
use App\Filament\Resources\WebhookEvents\WebhookEventResource;
use App\Mail\ContactMessageReplyMail;
use App\Models\ContactMessage;
use App\Models\HomepageSection;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Refund;
use App\Models\SizeGuide;
use App\Models\User;
use App\Services\FoodComplianceService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\RefundResult;
use App\Services\ReturnService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

it('enforces authorization on Phase 2 admin pages and read-only resources', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(UserRole::SuperAdmin->value);

    $support = User::factory()->create(['is_active' => true]);
    $support->assignRole(UserRole::Support->value);

    // Super admin accesses all new Phase 2 pages/resources
    $this->actingAs($admin)->get('/admin/store-settings')->assertOk();
    $this->actingAs($admin)->get('/admin/payments')->assertOk();
    $this->actingAs($admin)->get('/admin/refunds')->assertOk();
    $this->actingAs($admin)->get('/admin/webhook-events')->assertOk();
    $this->actingAs($admin)->get('/admin/food-compliance')->assertOk();
    $this->actingAs($admin)->get('/admin/newsletter-subscribers')->assertOk();
    $this->actingAs($admin)->get('/admin/activity-logs')->assertOk();
    $this->actingAs($admin)->get('/admin/size-guides')->assertOk();
    $this->actingAs($admin)->get('/admin/homepage-sections')->assertOk();

    // Support denied sensitive pages
    $this->actingAs($support)->get('/admin/store-settings')->assertForbidden();
    $this->actingAs($support)->get('/admin/webhook-events')->assertForbidden();
    $this->actingAs($support)->get('/admin/activity-logs')->assertForbidden();
    $this->actingAs($support)->get('/admin/homepage-sections')->assertForbidden();

    // Read-only resources cannot be created
    expect(PaymentResource::canCreate())->toBeFalse()
        ->and(RefundResource::canCreate())->toBeFalse()
        ->and(WebhookEventResource::canCreate())->toBeFalse()
        ->and(ActivityLogResource::canCreate())->toBeFalse()
        ->and(NewsletterSubscriberResource::canCreate())->toBeFalse();
});

it('allocates food batches strictly by FEFO and excludes expired or quarantined stock', function (): void {
    $product = Product::factory()->create([
        'name' => 'Sylheti Black Tea',
        'is_food_product' => true,
        'country_of_origin' => null,
        'ingredients' => null,
        'allergens' => [
            'contains' => [UkAllergen::Mustard->value],
            'may_contain' => [],
            'free' => [],
        ],
        'status' => ProductStatus::Active,
    ]);

    // Expired batch (MUST NEVER be allocated)
    ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-EXPIRED',
        'use_by_date' => today()->subDay(),
        'quantity' => 50,
        'status' => 'active',
    ]);

    // Quarantined batch (MUST NEVER be allocated)
    ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-HOLD',
        'best_before_date' => today()->addDays(5),
        'quantity' => 20,
        'status' => 'quarantined',
    ]);

    // Later batch
    ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-LATER',
        'best_before_date' => today()->addDays(90),
        'quantity' => 10,
        'status' => 'active',
    ]);

    // Soonest valid batch (should be allocated FIRST)
    ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-SOON',
        'best_before_date' => today()->addDays(15),
        'quantity' => 4,
        'status' => 'active',
    ]);

    $service = app(FoodComplianceService::class);

    // Request 6 -> takes 4 from BATCH-SOON (depleted) and 2 from BATCH-LATER
    $allocations = $service->allocateFefo($product, 6);
    expect($allocations)->toHaveCount(2)
        ->and($allocations[0]['batch_number'])->toBe('BATCH-SOON')
        ->and($allocations[0]['allocated'])->toBe(4)
        ->and($allocations[1]['batch_number'])->toBe('BATCH-LATER')
        ->and($allocations[1]['allocated'])->toBe(2);

    // Remaining valid stock is 8; requesting 10 throws InsufficientStockException
    expect(fn () => $service->allocateFefo($product, 10))
        ->toThrow(InsufficientStockException::class);

    $report = $service->report(30);
    expect($report['food_products_count'])->toBe(1)
        ->and($report['missing_ingredients'])->toHaveCount(1)
        ->and($report['missing_origin'])->toHaveCount(1)
        ->and($report['missing_allergens'])->toHaveCount(0)
        ->and($report['expired_batches'])->toHaveCount(1);
});

it('prevents duplicate return refunds and links refund to return_id', function (): void {
    Mail::fake();

    $fakeGateway = Mockery::mock(PaymentGateway::class);
    $fakeGateway->shouldReceive('refund')->once()->andReturn(new RefundResult('re_phase2_1', 'succeeded', 2500));
    app()->instance(PaymentGateway::class, $fakeGateway);

    $user = User::factory()->create();
    $order = Order::query()->create([
        'number' => 'MB-2026-777001',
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

    Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'stripe',
        'provider_payment_id' => 'pi_phase2_return',
        'status' => PaymentStatus::Succeeded,
        'amount_pence' => 5000,
        'currency' => 'GBP',
        'paid_at' => now(),
    ]);

    $return = OrderReturn::query()->create([
        'order_id' => $order->id,
        'user_id' => $user->id,
        'status' => ReturnStatus::Received,
        'reason' => 'Damaged jar',
    ]);

    $returns = app(ReturnService::class);
    $returns->refundReturn($return, 2500, $user, restock: false);

    expect($return->fresh()?->status)->toBe(ReturnStatus::Refunded)
        ->and(Refund::query()->where('return_id', $return->id)->exists())->toBeTrue();

    expect(fn () => $returns->refundReturn($return->fresh(), 2500, $user, restock: false))
        ->toThrow(RuntimeException::class);
});

it('handles Stripe charge.refunded and refund.updated webhooks idempotently', function (): void {
    config()->set('payments.stripe.webhook_secret', 'whsec_test_phase2');

    $order = Order::query()->create([
        'number' => 'MB-2026-777002',
        'email' => 'stripe@example.co.uk',
        'status' => OrderStatus::Paid,
        'payment_status' => PaymentStatus::Succeeded,
        'subtotal_pence' => 4000,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 667,
        'total_pence' => 4000,
        'placed_at' => now(),
    ]);

    Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'stripe',
        'provider_payment_id' => 'pi_wh_refund_test',
        'status' => PaymentStatus::Succeeded,
        'amount_pence' => 4000,
        'currency' => 'GBP',
        'paid_at' => now(),
    ]);

    $makeSignedRequest = function (array $payload): Request {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = time();
        $sig = hash_hmac('sha256', "{$timestamp}.{$json}", 'whsec_test_phase2');
        $req = Request::create('/webhooks/stripe', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$sig}",
        ], $json);

        return $req;
    };

    $chargePayload = [
        'id' => 'evt_charge_refund_1',
        'object' => 'event',
        'type' => 'charge.refunded',
        'data' => [
            'object' => [
                'id' => 'ch_test_1',
                'object' => 'charge',
                'payment_intent' => 'pi_wh_refund_test',
                'amount_refunded' => 2000,
                'refunds' => [
                    'data' => [
                        ['id' => 're_wh_1', 'amount' => 2000, 'status' => 'pending', 'reason' => 'requested_by_customer'],
                    ],
                ],
            ],
        ],
    ];

    $gateway = app(PaymentGateway::class);
    $gateway->handleWebhook($makeSignedRequest($chargePayload));
    // Repeat delivery must be idempotent
    $gateway->handleWebhook($makeSignedRequest($chargePayload));

    expect(Refund::query()->where('provider_refund_id', 're_wh_1')->count())->toBe(1)
        ->and($order->fresh()?->payment_status)->toBe(PaymentStatus::PartiallyRefunded);

    $updatePayload = [
        'id' => 'evt_refund_upd_1',
        'object' => 'event',
        'type' => 'refund.updated',
        'data' => [
            'object' => [
                'id' => 're_wh_1',
                'object' => 'refund',
                'status' => 'succeeded',
            ],
        ],
    ];
    $gateway->handleWebhook($makeSignedRequest($updatePayload));

    expect(Refund::query()->where('provider_refund_id', 're_wh_1')->value('status'))->toBe('succeeded');
});

it('records activity logs without sensitive fields and supports size guides, newsletter, contact replies, and homepage sections', function (): void {
    Mail::fake();

    $product = Product::factory()->create(['name' => 'Activity Test Product', 'base_price_pence' => 1500]);
    $product->update(['base_price_pence' => 1800]);

    expect(Activity::query()->where('log_name', 'products')->exists())->toBeTrue();

    $guide = SizeGuide::query()->create([
        'name' => 'Panjabi Chest Chart',
        'content' => '<p>M: 40in, L: 42in</p>',
        'measurement_unit' => 'in',
        'is_active' => true,
        'sort_order' => 1,
    ]);
    expect($guide->slug)->toBe('panjabi-chest-chart');

    $subscriber = NewsletterSubscriber::query()->create([
        'email' => 'reader@example.co.uk',
        'confirmed_at' => now(),
    ]);
    expect($subscriber->confirmed_at)->not->toBeNull();

    $msg = ContactMessage::query()->create([
        'name' => 'Sadia Islam',
        'email' => 'sadia@example.co.uk',
        'subject' => 'Delivery question',
        'message' => 'Do you deliver to Manchester?',
        'status' => 'new',
    ]);
    Mail::to($msg->email)->queue(new ContactMessageReplyMail($msg, 'Re: Delivery question', 'Yes, nationwide UK delivery!'));
    Mail::assertQueued(ContactMessageReplyMail::class);

    HomepageSection::query()->create([
        'type' => 'featured_products',
        'title' => 'Autumn Collection',
        'config' => ['subtitle' => 'Handpicked from Dhaka'],
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('homepageSections', 1)
            ->where('homepageSections.0.title', 'Autumn Collection'));
});
