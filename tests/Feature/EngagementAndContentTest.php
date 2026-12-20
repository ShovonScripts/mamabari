<?php

declare(strict_types=1);

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Mail\ContactMessageReceivedMail;
use App\Mail\NewsletterConfirmMail;
use App\Mail\ReturnStatusMail;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ReviewService;
use Database\Seeders\ContentSeeder;
use Illuminate\Support\Facades\Mail;

it('submits reviews and recalculates product rating aggregates on approval', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['status' => ProductStatus::Active]);

    $this->actingAs($user)
        ->post("/products/{$product->slug}/reviews", [
            'rating' => 5,
            'title' => 'Beautiful weave',
            'body' => 'Arrived swiftly in London and the fabric quality is superb.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $review = Review::query()->firstOrFail();
    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($product->fresh()?->rating_count)->toBe(0);

    app(ReviewService::class)->moderate($review, ReviewStatus::Approved);

    expect($product->fresh()?->rating_count)->toBe(1)
        ->and($product->fresh()?->rating_average)->toBe(5.0);
});

it('renders seeded UK legal and info CMS pages', function (): void {
    $this->seed(ContentSeeder::class);

    foreach (['/about', '/delivery-information', '/returns-policy', '/privacy-policy', '/terms-and-conditions', '/cookie-policy', '/faq'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('handles contact form submissions and ignores honeypot bots', function (): void {
    Mail::fake();

    // Bot submission ignored
    $this->post('/contact', [
        'name' => 'Bot',
        'email' => 'bot@spam.test',
        'subject' => 'Spam',
        'message' => 'Buy cheap watches now!',
        'website' => 'http://spam.test',
    ])->assertRedirect();
    expect(ContactMessage::query()->count())->toBe(0);

    // Valid submission saved + email queued
    $this->post('/contact', [
        'name' => 'Farhana Islam',
        'email' => 'farhana@example.co.uk',
        'subject' => 'Sizing enquiry',
        'message' => 'Could you confirm the sleeve length on the size M Panjabi?',
    ])->assertRedirect();

    expect(ContactMessage::query()->count())->toBe(1);
    Mail::assertQueued(ContactMessageReceivedMail::class);
});

it('supports newsletter double opt-in and unsubscribe', function (): void {
    Mail::fake();

    $this->post('/newsletter', ['email' => 'reader@example.co.uk'])->assertRedirect();

    $subscriber = NewsletterSubscriber::query()->where('email', 'reader@example.co.uk')->firstOrFail();
    expect($subscriber->confirmed_at)->toBeNull();
    Mail::assertQueued(NewsletterConfirmMail::class);

    $this->get("/newsletter/confirm/{$subscriber->confirmation_token}")->assertRedirect('/');
    $subscriber->refresh();
    expect($subscriber->confirmed_at)->not->toBeNull();

    $this->get("/newsletter/unsubscribe/{$subscriber->confirmation_token}")->assertRedirect('/');
    expect($subscriber->fresh()?->unsubscribed_at)->not->toBeNull();
});

it('allows customers to request a return for their order', function (): void {
    Mail::fake();

    $user = User::factory()->create();
    $vendor = Vendor::factory()->create(['is_platform' => true]);
    $product = Product::factory()->create(['vendor_id' => $vendor->id]);

    $order = Order::query()->create([
        'number' => 'MB-2026-999001',
        'user_id' => $user->id,
        'email' => $user->email,
        'status' => OrderStatus::Delivered,
        'payment_status' => PaymentStatus::Succeeded,
        'fulfilment_status' => FulfilmentStatus::Fulfilled,
        'currency' => 'GBP',
        'subtotal_pence' => 4500,
        'total_pence' => 4500,
        'placed_at' => now()->subDays(3),
    ]);

    $order->items()->create([
        'product_id' => $product->id,
        'vendor_id' => $vendor->id,
        'name' => $product->name,
        'quantity' => 1,
        'unit_price_pence' => 4500,
        'total_pence' => 4500,
    ]);

    $this->actingAs($user)
        ->post("/account/orders/{$order->number}/returns", [
            'reason' => 'Size did not fit',
            'customer_comment' => 'Would prefer a larger size.',
        ])
        ->assertRedirect();

    $return = OrderReturn::query()->where('order_id', $order->id)->firstOrFail();
    expect($return->status)->toBe(ReturnStatus::Requested);
    Mail::assertQueued(ReturnStatusMail::class);
});
