<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\MailConfigService;
use App\Services\TelegramNotificationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;

it('renders the Telegram & SMTP settings page for super admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');

    $this->actingAs($admin)
        ->get('/admin/notification-settings')
        ->assertOk()
        ->assertSee('Telegram Order Notification Bot')
        ->assertSee('SMTP / Email Settings');
});

it('sends a Telegram notification when an order is placed and paid', function (): void {
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
    ]);

    $service = app(TelegramNotificationService::class);
    $service->saveSettings([
        'telegram_enabled' => true,
        'telegram_bot_token' => '123456:TEST_TOKEN',
        'telegram_chat_id' => '-100999888',
        'telegram_notify_new_order' => true,
        'telegram_notify_payment_paid' => true,
    ]);

    $order = Order::query()->create([
        'number' => 'MB-TEST-1001',
        'email' => 'customer@example.co.uk',
        'status' => OrderStatus::AwaitingPayment,
        'payment_status' => PaymentStatus::Pending,
        'subtotal_pence' => 14500,
        'discount_pence' => 0,
        'shipping_pence' => 0,
        'tax_pence' => 2417,
        'total_pence' => 14500,
        'placed_at' => now(),
    ]);

    $service->sendOrderPlaced($order);
    $service->sendOrderPaid($order);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'bot123456:TEST_TOKEN/sendMessage')
        && $request['chat_id'] === '-100999888'
        && str_contains((string) $request['text'], 'MB-TEST-1001'));
});

it('saves SMTP settings and applies runtime mail configuration', function (): void {
    $mailService = app(MailConfigService::class);

    $mailService->saveSettings([
        'smtp_enabled' => true,
        'smtp_mailer' => 'smtp',
        'smtp_host' => 'smtp.example.co.uk',
        'smtp_port' => '465',
        'smtp_encryption' => 'ssl',
        'smtp_username' => 'mailer@mamabari.co.uk',
        'smtp_password' => 'secret-pass',
        'smtp_from_address' => 'orders@mamabari.co.uk',
        'smtp_from_name' => 'Mamabari Store',
    ]);

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.co.uk')
        ->and(config('mail.mailers.smtp.port'))->toBe(465)
        ->and(config('mail.from.address'))->toBe('orders@mamabari.co.uk')
        ->and(config('mail.from.name'))->toBe('Mamabari Store');
});
