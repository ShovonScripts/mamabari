<?php

declare(strict_types=1);

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\GdprService;
use App\Services\ReportService;
use Database\Seeders\RolesAndPermissionsSeeder;

it('computes sales summary, VAT breakdown, and stock valuation accurately', function (): void {
    $vendor = Vendor::factory()->create(['is_platform' => true]);
    $product = Product::factory()->create([
        'vendor_id' => $vendor->id,
        'base_price_pence' => 12000,
        'stock_quantity' => 5,
        'low_stock_threshold' => 5,
    ]);

    $order = Order::query()->create([
        'number' => 'MB-2026-500001',
        'email' => 'buyer@example.co.uk',
        'status' => OrderStatus::Paid,
        'payment_status' => PaymentStatus::Succeeded,
        'fulfilment_status' => FulfilmentStatus::Unfulfilled,
        'currency' => 'GBP',
        'subtotal_pence' => 12000,
        'tax_pence' => 2000,
        'total_pence' => 12000,
        'placed_at' => now(),
    ]);

    $order->items()->create([
        'product_id' => $product->id,
        'vendor_id' => $vendor->id,
        'name' => $product->name,
        'quantity' => 1,
        'unit_price_pence' => 12000,
        'tax_rate_bps' => 2000,
        'tax_pence' => 2000,
        'total_pence' => 12000,
    ]);

    $reports = app(ReportService::class);
    $sales = $reports->salesSummary(now()->subDays(7), now());
    expect($sales['orders_count'])->toBe(1)
        ->and($sales['revenue_pence'])->toBe(12000)
        ->and($sales['vat_pence'])->toBe(2000);

    $vat = $reports->vatBreakdown(now()->subDays(7), now());
    expect($vat)->toHaveCount(1)
        ->and((int) $vat->first()->total_vat_pence)->toBe(2000);

    $stock = $reports->stockValuation();
    expect($stock['total_units'])->toBe(5)
        ->and($stock['retail_value_pence'])->toBe(60000)
        ->and($stock['low_stock_count'])->toBe(1);
});

it('exports and anonymises customer data under UK GDPR while preserving orders', function (): void {
    $user = User::factory()->create(['name' => 'Salma Begum', 'email' => 'salma@example.co.uk']);
    Address::factory()->create(['user_id' => $user->id]);

    $order = Order::query()->create([
        'number' => 'MB-2026-500002',
        'user_id' => $user->id,
        'email' => $user->email,
        'status' => OrderStatus::Delivered,
        'payment_status' => PaymentStatus::Succeeded,
        'fulfilment_status' => FulfilmentStatus::Fulfilled,
        'currency' => 'GBP',
        'subtotal_pence' => 5000,
        'total_pence' => 5000,
        'placed_at' => now(),
    ]);

    $gdpr = app(GdprService::class);
    $export = $gdpr->exportUserData($user);

    expect($export['profile']['email'])->toBe('salma@example.co.uk')
        ->and($export['addresses'])->toHaveCount(1)
        ->and($export['orders'])->toHaveCount(1);

    // Self-service download endpoint works
    $this->actingAs($user)
        ->get('/account/export-data')
        ->assertOk()
        ->assertJsonPath('profile.email', 'salma@example.co.uk');

    // Anonymise removes PII but preserves order record
    $gdpr->anonymiseUser($user);
    $user->refresh();

    expect($user->name)->toBe('Deleted Customer')
        ->and($user->is_active)->toBeFalse()
        ->and($user->addresses()->count())->toBe(0)
        ->and($order->fresh()?->total_pence)->toBe(5000)
        ->and($order->fresh()?->email)->not->toBe('salma@example.co.uk');
});

it('renders the Filament dashboard with widgets and reports page for super admin', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(UserRole::SuperAdmin->value);

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->actingAs($admin)->get('/admin/reports')->assertOk();
});
