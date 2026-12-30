<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\PricingService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingQuoteController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly PricingService $pricingService,
        private readonly ShippingService $shippingService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $postcode = (string) $request->query('postcode', 'E1 6RF');
        $cart = $this->cartService->findFromRequest($request);

        if ($cart === null) {
            $quotes = $this->shippingService->quote(
                postcode: $postcode,
                subtotalAfterDiscountPence: 0,
                totalWeightGrams: 0,
                freeShippingCoupon: false,
            );

            return response()->json(['data' => $quotes]);
        }

        $calc = $this->pricingService->calculateCart($cart, null, $request->user());
        $afterDiscount = max(0, $calc['subtotal_pence'] - $calc['discount_pence']);

        $quotes = $this->shippingService->quote(
            postcode: $postcode,
            subtotalAfterDiscountPence: $afterDiscount,
            totalWeightGrams: $calc['total_weight_grams'],
            freeShippingCoupon: $calc['free_shipping_by_coupon'],
        );

        return response()->json(['data' => $quotes]);
    }
}
