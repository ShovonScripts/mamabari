<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;

class CouponService
{
    /**
     * Validate whether a coupon can be applied to the given basket.
     *
     * @throws InvalidCouponException
     */
    public function validateForCart(Coupon $coupon, Cart $cart, ?User $user = null): void
    {
        if (! $coupon->is_active) {
            throw new InvalidCouponException('This voucher code is no longer active.');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            throw new InvalidCouponException('This voucher code is not valid yet.');
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            throw new InvalidCouponException('This voucher code has expired.');
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new InvalidCouponException('This voucher code has reached its usage limit.');
        }

        if ($user !== null && $coupon->usage_limit_per_user !== null) {
            $userUses = $coupon->usages()->where('user_id', $user->id)->count();
            if ($userUses >= $coupon->usage_limit_per_user) {
                throw new InvalidCouponException('You have already used this voucher code the maximum number of times.');
            }
        }

        if ($coupon->first_order_only && $user !== null) {
            $hasPreviousOrder = Order::query()
                ->where('user_id', $user->id)
                ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::AwaitingPayment->value])
                ->exists();

            if ($hasPreviousOrder || $coupon->usages()->where('user_id', $user->id)->exists()) {
                throw new InvalidCouponException('This voucher is only valid on your first order.');
            }
        }

        $eligibleSubtotal = $this->eligibleSubtotalPence($coupon, $cart);

        if ($eligibleSubtotal <= 0 && $coupon->applies_to !== 'all') {
            throw new InvalidCouponException('This voucher does not apply to the items in your basket.');
        }

        $cartSubtotal = $this->cartSubtotalPence($cart);
        if ($coupon->min_subtotal_pence !== null && $cartSubtotal < $coupon->min_subtotal_pence) {
            $minFormatted = Money::ofPence($coupon->min_subtotal_pence)->format();
            throw new InvalidCouponException("A minimum spend of {$minFormatted} is required for this voucher.");
        }
    }

    /**
     * Calculate discount in integer pence for the given basket.
     */
    public function calculateDiscountPence(Coupon $coupon, Cart $cart): int
    {
        if ($coupon->type === CouponType::FreeShipping) {
            return 0;
        }

        $eligibleSubtotal = $this->eligibleSubtotalPence($coupon, $cart);

        if ($eligibleSubtotal <= 0) {
            return 0;
        }

        $discount = match ($coupon->type) {
            CouponType::Percentage => Money::ofPence($eligibleSubtotal)->percentage($coupon->value)->toPence(),
            CouponType::Fixed => min($coupon->value, $eligibleSubtotal),
        };

        if ($coupon->max_discount_pence !== null) {
            $discount = min($discount, $coupon->max_discount_pence);
        }

        return max(0, $discount);
    }

    private function cartSubtotalPence(Cart $cart): int
    {
        $cart->loadMissing(['items.product', 'items.variant']);

        return (int) $cart->items->sum(function (CartItem $item): int {
            $unitPrice = $item->variant !== null
                ? $item->variant->effectivePricePence()
                : $item->product->base_price_pence;

            return $unitPrice * $item->quantity;
        });
    }

    private function eligibleSubtotalPence(Coupon $coupon, Cart $cart): int
    {
        $cart->loadMissing(['items.product.categories', 'items.variant']);

        if ($coupon->applies_to === 'all') {
            return $this->cartSubtotalPence($cart);
        }

        $allowedCategoryIds = $coupon->applies_to === 'categories'
            ? $coupon->categories()->pluck('categories.id')->all()
            : [];

        $allowedProductIds = $coupon->applies_to === 'products'
            ? $coupon->products()->pluck('products.id')->all()
            : [];

        return (int) $cart->items->sum(function (CartItem $item) use ($coupon, $allowedCategoryIds, $allowedProductIds): int {
            $eligible = match ($coupon->applies_to) {
                'categories' => in_array($item->product->category_id, $allowedCategoryIds, true)
                    || $item->product->categories->pluck('id')->intersect($allowedCategoryIds)->isNotEmpty(),
                'products' => in_array($item->product_id, $allowedProductIds, true),
                default => true,
            };

            if (! $eligible) {
                return 0;
            }

            $unitPrice = $item->variant !== null
                ? $item->variant->effectivePricePence()
                : $item->product->base_price_pence;

            return $unitPrice * $item->quantity;
        });
    }
}
