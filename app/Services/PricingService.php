<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponType;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Support\Money;

class PricingService
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
    ) {}

    /**
     * Compute authoritative server-side totals for a basket + chosen delivery method.
     * Prices are VAT-inclusive (UK B2C); VAT is extracted per line item for invoices.
     *
     * @return array{
     *   lines: list<array{
     *     product_id: int,
     *     variant_id: ?int,
     *     vendor_id: int,
     *     name: string,
     *     variant_label: ?string,
     *     sku: ?string,
     *     image_path: ?string,
     *     quantity: int,
     *     unit_price_pence: int,
     *     discount_pence: int,
     *     tax_rate_bps: int,
     *     tax_pence: int,
     *     total_pence: int,
     *     weight_grams: int
     *   }>,
     *   subtotal_pence: int,
     *   discount_pence: int,
     *   shipping_pence: int,
     *   tax_pence: int,
     *   total_pence: int,
     *   total_weight_grams: int,
     *   coupon_code: ?string,
     *   free_shipping_by_coupon: bool
     * }
     */
    public function calculateCart(
        Cart $cart,
        ?ShippingMethod $shippingMethod = null,
        ?User $user = null,
    ): array {
        $cart->loadMissing([
            'coupon',
            'items.product.taxClass.rates',
            'items.product.media',
            'items.variant.attributeValues',
        ]);

        $rawLines = [];
        $subtotalPence = 0;
        $totalWeightGrams = 0;

        foreach ($cart->items as $item) {
            /** @var CartItem $item */
            $unitPrice = $item->variant !== null
                ? $item->variant->effectivePricePence($item->product->base_price_pence)
                : $item->product->base_price_pence;

            $lineGross = $unitPrice * $item->quantity;
            $subtotalPence += $lineGross;

            $unitWeight = $item->variant->weight_grams ?? $item->product->weight_grams;
            $lineWeight = $unitWeight * $item->quantity;
            $totalWeightGrams += $lineWeight;

            $taxRateBps = $item->product->taxClass->rates
                ->where('country_code', 'GB')
                ->where('is_active', true)
                ->first()->rate_bps ?? 2000;

            $rawLines[] = [
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'vendor_id' => $item->product->vendor_id,
                'name' => $item->product->name,
                'variant_label' => $item->variant?->label(),
                'sku' => $item->variant->sku ?? $item->product->sku,
                'image_path' => $item->product->getFirstMediaUrl('gallery', 'thumb') ?: null,
                'quantity' => $item->quantity,
                'unit_price_pence' => $unitPrice,
                'line_gross_pence' => $lineGross,
                'tax_rate_bps' => $taxRateBps,
                'weight_grams' => $lineWeight,
            ];
        }

        // Discount
        $discountPence = 0;
        $couponCode = null;
        $freeShippingByCoupon = false;

        if ($cart->coupon !== null) {
            try {
                $this->coupons->validateForCart($cart->coupon, $cart, $user);
                $discountPence = $this->coupons->calculateDiscountPence($cart->coupon, $cart);
                $couponCode = $cart->coupon->code;
                $freeShippingByCoupon = $cart->coupon->type === CouponType::FreeShipping;
            } catch (InvalidCouponException) {
                // Ignore invalid coupon during calculation
            }
        }

        // Distribute discount proportionally across lines so per-line VAT is exact
        $remainingDiscount = $discountPence;
        $lines = [];
        $totalTaxPence = 0;
        $lineCount = count($rawLines);

        foreach ($rawLines as $idx => $raw) {
            $lineDiscount = 0;
            if ($discountPence > 0 && $subtotalPence > 0) {
                if ($idx === $lineCount - 1) {
                    $lineDiscount = min($remainingDiscount, $raw['line_gross_pence']);
                } else {
                    $lineDiscount = (int) round(($raw['line_gross_pence'] / $subtotalPence) * $discountPence);
                    $lineDiscount = min($lineDiscount, $remainingDiscount, $raw['line_gross_pence']);
                }
                $remainingDiscount -= $lineDiscount;
            }

            $lineTotal = max(0, $raw['line_gross_pence'] - $lineDiscount);
            $lineVat = Money::ofPence($lineTotal)->extractVatFromGross($raw['tax_rate_bps'])->toPence();
            $totalTaxPence += $lineVat;

            $lines[] = [
                'product_id' => $raw['product_id'],
                'variant_id' => $raw['variant_id'],
                'vendor_id' => $raw['vendor_id'],
                'name' => $raw['name'],
                'variant_label' => $raw['variant_label'],
                'sku' => $raw['sku'],
                'image_path' => $raw['image_path'],
                'quantity' => $raw['quantity'],
                'unit_price_pence' => $raw['unit_price_pence'],
                'discount_pence' => $lineDiscount,
                'tax_rate_bps' => $raw['tax_rate_bps'],
                'tax_pence' => $lineVat,
                'total_pence' => $lineTotal,
                'weight_grams' => $raw['weight_grams'],
            ];
        }

        $afterDiscount = max(0, $subtotalPence - $discountPence);
        $shippingPence = 0;

        if ($shippingMethod !== null) {
            $computedShipping = $this->shipping->calculateMethodPrice(
                $shippingMethod,
                $afterDiscount,
                $totalWeightGrams,
                null,
                $freeShippingByCoupon,
            );

            if ($computedShipping === null) {
                throw new \RuntimeException('The selected delivery method is not available for your basket.');
            }

            $shippingPence = $computedShipping;
        }

        // Extract 20% VAT on delivery if applicable
        if ($shippingPence > 0) {
            $totalTaxPence += Money::ofPence($shippingPence)->extractVatFromGross(2000)->toPence();
        }

        $totalPence = $afterDiscount + $shippingPence;

        return [
            'lines' => $lines,
            'subtotal_pence' => $subtotalPence,
            'discount_pence' => $discountPence,
            'shipping_pence' => $shippingPence,
            'tax_pence' => $totalTaxPence,
            'total_pence' => $totalPence,
            'total_weight_grams' => $totalWeightGrams,
            'coupon_code' => $couponCode,
            'free_shipping_by_coupon' => $freeShippingByCoupon,
        ];
    }
}
