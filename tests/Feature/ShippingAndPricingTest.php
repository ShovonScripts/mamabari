<?php

declare(strict_types=1);

use App\Enums\CouponType;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\TaxClass;
use App\Models\TaxRate;
use App\Services\PricingService;
use App\Services\ShippingService;
use Database\Seeders\ShippingSeeder;

it('selects UK shipping zones by postcode prefix and applies free shipping threshold', function (): void {
    $this->seed(ShippingSeeder::class);

    $shipping = app(ShippingService::class);

    // UK Mainland below £60 -> £3.99
    $mainlandQuotes = $shipping->quote('E1 6RF', 3000, 500);
    expect($mainlandQuotes[0]['zone_name'])->toBe('UK Mainland')
        ->and($mainlandQuotes[0]['price_pence'])->toBe(399);

    // UK Mainland >= £60 -> Free
    $freeQuotes = $shipping->quote('SW1A 1AA', 6500, 500);
    expect($freeQuotes[0]['price_pence'])->toBe(0)
        ->and($freeQuotes[0]['is_free'])->toBeTrue();

    // Northern Ireland BT postcode -> NI zone £5.99
    $niQuotes = $shipping->quote('BT1 5GS', 3000, 500);
    expect($niQuotes[0]['zone_name'])->toBe('Northern Ireland')
        ->and($niQuotes[0]['price_pence'])->toBe(599);

    // Scottish Highlands IV postcode -> Highlands zone £6.99
    $hlQuotes = $shipping->quote('IV1 1AA', 3000, 500);
    expect($hlQuotes[0]['zone_name'])->toBe('Scottish Highlands & Islands')
        ->and($hlQuotes[0]['price_pence'])->toBe(699);
});

it('calculates VAT extraction, coupon discount, and delivery in PricingService', function (): void {
    $this->seed(ShippingSeeder::class);

    $standardTax = TaxClass::factory()->create(['name' => 'Standard 20%']);
    TaxRate::factory()->create(['tax_class_id' => $standardTax->id, 'country_code' => 'GB', 'rate_bps' => 2000]);

    $zeroTax = TaxClass::factory()->create(['name' => 'Zero Rated']);
    TaxRate::factory()->create(['tax_class_id' => $zeroTax->id, 'country_code' => 'GB', 'rate_bps' => 0]);

    $saree = Product::factory()->create(['tax_class_id' => $standardTax->id, 'base_price_pence' => 12000]); // £120 (20% VAT)
    $book = Product::factory()->create(['tax_class_id' => $zeroTax->id, 'base_price_pence' => 2000]); // £20 (0% VAT)

    $coupon = Coupon::factory()->create(['type' => CouponType::Fixed, 'value' => 1400]); // £14 off

    $cart = Cart::query()->create(['session_token' => 'pricing-test', 'coupon_id' => $coupon->id]);
    $cart->items()->create(['product_id' => $saree->id, 'quantity' => 1, 'unit_price_pence' => 12000]);
    $cart->items()->create(['product_id' => $book->id, 'quantity' => 1, 'unit_price_pence' => 2000]);

    $method = ShippingMethod::query()->where('name', 'Standard UK Delivery')->firstOrFail();

    $calc = app(PricingService::class)->calculateCart($cart, $method);

    // Subtotal £140, discount £14 -> £126 (free shipping over £60)
    expect($calc['subtotal_pence'])->toBe(14000)
        ->and($calc['discount_pence'])->toBe(1400)
        ->and($calc['shipping_pence'])->toBe(0)
        ->and($calc['total_pence'])->toBe(12600)
        ->and($calc['tax_pence'])->toBeGreaterThan(0);
});

it('serves shipping quotes via the API endpoint for guests without session errors', function (): void {
    $this->seed(ShippingSeeder::class);

    $response = $this->getJson('/api/v1/shipping/quote?postcode=E1%206RF');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                ['id', 'name', 'zone_name', 'price_pence', 'is_free'],
            ],
        ]);
});
