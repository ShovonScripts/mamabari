<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidCouponException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly SettingsService $settings,
    ) {}

    public function findFromRequest(Request $request): ?Cart
    {
        $user = $request->user();
        if ($user !== null) {
            return Cart::query()->where('user_id', $user->id)->first();
        }

        $token = $request->session()->get('cart_token');
        if (! is_string($token) || $token === '') {
            return null;
        }

        return Cart::query()
            ->where('session_token', $token)
            ->whereNull('user_id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function emptySummary(): array
    {
        $thresholdSetting = $this->settings->get('free_shipping_threshold_pence', 6000);
        $freeThreshold = is_numeric($thresholdSetting) ? (int) $thresholdSetting : 6000;

        return [
            'items' => [],
            'item_count' => 0,
            'subtotal_pence' => 0,
            'discount_pence' => 0,
            'total_before_shipping_pence' => 0,
            'coupon' => null,
            'free_shipping_threshold_pence' => $freeThreshold,
            'remaining_for_free_shipping_pence' => $freeThreshold,
            'qualifies_for_free_shipping' => false,
        ];
    }

    public function resolveFromRequest(Request $request): Cart
    {
        $user = $request->user();
        if ($user !== null) {
            return $this->resolveCart($user, '');
        }

        $token = $request->session()->get('cart_token');
        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            $request->session()->put('cart_token', $token);
        }

        return $this->resolveCart(null, $token);
    }

    public function resolveCart(?User $user, string $sessionToken): Cart
    {
        if ($user !== null) {
            return Cart::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['expires_at' => now()->addDays(30)],
            );
        }

        return Cart::query()->firstOrCreate(
            ['session_token' => $sessionToken, 'user_id' => null],
            ['expires_at' => now()->addDays(14)],
        );
    }

    /**
     * @throws InsufficientStockException
     */
    public function addItem(Cart $cart, Product $product, ?ProductVariant $variant, int $quantity): CartItem
    {
        if ($quantity < 1) {
            throw new InsufficientStockException('Quantity must be at least 1.');
        }

        if ($product->status !== ProductStatus::Active) {
            throw new InsufficientStockException('This product is currently unavailable.');
        }

        if ($product->type === ProductType::Variable && $variant === null) {
            throw new InsufficientStockException('Please select an option before adding to your basket.');
        }

        if ($variant !== null && ($variant->product_id !== $product->id || ! $variant->is_active)) {
            throw new InsufficientStockException('The selected option is unavailable.');
        }

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('variant_id', $variant?->id)
            ->first();

        $desiredQty = ($existing->quantity ?? 0) + $quantity;
        $available = $this->availableStock($product, $variant);

        if ($product->track_inventory && $desiredQty > $available) {
            $message = $available === 0
                ? 'Sorry, this item is currently out of stock.'
                : "Only {$available} left in stock.";
            throw new InsufficientStockException($message);
        }

        $unitPrice = $variant !== null
            ? $variant->effectivePricePence($product->base_price_pence)
            : $product->base_price_pence;

        if ($existing !== null) {
            $existing->update([
                'quantity' => $desiredQty,
                'unit_price_pence' => $unitPrice,
            ]);

            return $existing;
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $quantity,
            'unit_price_pence' => $unitPrice,
        ]);
    }

    /**
     * @throws InsufficientStockException
     */
    public function updateQuantity(Cart $cart, CartItem $item, int $quantity): void
    {
        if ($item->cart_id !== $cart->id) {
            return;
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $item->loadMissing(['product', 'variant']);
        $available = $this->availableStock($item->product, $item->variant);

        if ($item->product->track_inventory && $quantity > $available) {
            throw new InsufficientStockException(
                $available === 0
                    ? 'Sorry, this item is now out of stock.'
                    : "Only {$available} left in stock.",
            );
        }

        $unitPrice = $item->variant !== null
            ? $item->variant->effectivePricePence($item->product->base_price_pence)
            : $item->product->base_price_pence;

        $item->update([
            'quantity' => $quantity,
            'unit_price_pence' => $unitPrice,
        ]);
    }

    public function removeItem(Cart $cart, CartItem $item): void
    {
        if ($item->cart_id === $cart->id) {
            $item->delete();
        }
    }

    /**
     * Merge guest basket into authenticated user's basket on login.
     */
    public function mergeGuestCart(string $sessionToken, User $user): void
    {
        $guestCart = Cart::query()
            ->with(['items.product', 'items.variant'])
            ->where('session_token', $sessionToken)
            ->whereNull('user_id')
            ->first();

        if ($guestCart === null) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $userCart = $this->resolveCart($user, '');

            foreach ($guestCart->items as $guestItem) {
                $existing = $userCart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->where('variant_id', $guestItem->variant_id)
                    ->first();

                $available = $this->availableStock($guestItem->product, $guestItem->variant);
                $desired = ($existing->quantity ?? 0) + $guestItem->quantity;
                $capped = $guestItem->product->track_inventory ? min($desired, max(0, $available)) : $desired;

                if ($capped <= 0) {
                    continue;
                }

                $unitPrice = $guestItem->variant !== null
                    ? $guestItem->variant->effectivePricePence($guestItem->product->base_price_pence)
                    : $guestItem->product->base_price_pence;

                if ($existing !== null) {
                    $existing->update([
                        'quantity' => $capped,
                        'unit_price_pence' => $unitPrice,
                    ]);
                } else {
                    $userCart->items()->create([
                        'product_id' => $guestItem->product_id,
                        'variant_id' => $guestItem->variant_id,
                        'quantity' => $capped,
                        'unit_price_pence' => $unitPrice,
                    ]);
                }
            }

            if ($userCart->coupon_id === null && $guestCart->coupon_id !== null) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });
    }

    /**
     * Validate all basket items against current stock and prices.
     *
     * @return list<string> Warnings for any items adjusted or removed
     */
    public function validateAndSync(Cart $cart): array
    {
        $cart->loadMissing(['items.product', 'items.variant']);
        $warnings = [];

        foreach ($cart->items as $item) {
            if ($item->product->status !== ProductStatus::Active) {
                $warnings[] = "{$item->product->name} is no longer available and was removed from your basket.";
                $item->delete();

                continue;
            }

            $available = $this->availableStock($item->product, $item->variant);
            if ($item->product->track_inventory && $available <= 0) {
                $warnings[] = "{$item->product->name} is out of stock and was removed from your basket.";
                $item->delete();

                continue;
            }

            if ($item->product->track_inventory && $item->quantity > $available) {
                $warnings[] = "Quantity for {$item->product->name} was reduced to {$available} (maximum available).";
                $item->update(['quantity' => $available]);
            }

            $currentPrice = $item->variant !== null
                ? $item->variant->effectivePricePence($item->product->base_price_pence)
                : $item->product->base_price_pence;

            if ($item->unit_price_pence !== $currentPrice) {
                $item->update(['unit_price_pence' => $currentPrice]);
            }
        }

        return $warnings;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Cart $cart, ?User $user = null): array
    {
        $cart->load([
            'coupon',
            'items.product.media',
            'items.variant.attributeValues',
        ]);

        $items = $cart->items->map(function (CartItem $item): array {
            $unitPrice = $item->variant !== null
                ? $item->variant->effectivePricePence($item->product->base_price_pence)
                : $item->product->base_price_pence;

            $available = $this->availableStock($item->product, $item->variant);

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'name' => $item->product->name,
                'slug' => $item->product->slug,
                'variant_label' => $item->variant?->label(),
                'sku' => $item->variant->sku ?? $item->product->sku,
                'image_url' => $item->product->getFirstMediaUrl('gallery', 'thumb') ?: null,
                'unit_price_pence' => $unitPrice,
                'quantity' => $item->quantity,
                'line_total_pence' => $unitPrice * $item->quantity,
                'max_quantity' => $item->product->track_inventory ? max(1, $available) : 99,
            ];
        })->values()->all();

        $subtotalPence = (int) array_sum(array_column($items, 'line_total_pence'));
        $itemCount = (int) array_sum(array_column($items, 'quantity'));

        $discountPence = 0;
        $couponData = null;
        $freeShippingByCoupon = false;

        if ($cart->coupon !== null) {
            try {
                $this->coupons->validateForCart($cart->coupon, $cart, $user);
                $discountPence = $this->coupons->calculateDiscountPence($cart->coupon, $cart);
                $freeShippingByCoupon = $cart->coupon->type === CouponType::FreeShipping;
                $couponData = [
                    'code' => $cart->coupon->code,
                    'type' => $cart->coupon->type->value,
                    'discount_pence' => $discountPence,
                ];
            } catch (InvalidCouponException) {
                $cart->update(['coupon_id' => null]);
            }
        }

        $thresholdSetting = $this->settings->get('free_shipping_threshold_pence', 6000);
        $freeThreshold = is_numeric($thresholdSetting) ? (int) $thresholdSetting : 6000;
        $afterDiscount = max(0, $subtotalPence - $discountPence);
        $remainingForFreeShipping = $freeShippingByCoupon ? 0 : max(0, $freeThreshold - $afterDiscount);

        return [
            'items' => $items,
            'item_count' => $itemCount,
            'subtotal_pence' => $subtotalPence,
            'discount_pence' => $discountPence,
            'total_before_shipping_pence' => $afterDiscount,
            'coupon' => $couponData,
            'free_shipping_threshold_pence' => $freeThreshold,
            'remaining_for_free_shipping_pence' => $remainingForFreeShipping,
            'qualifies_for_free_shipping' => $freeShippingByCoupon || $afterDiscount >= $freeThreshold,
        ];
    }

    public function applyCoupon(Cart $cart, string $code, ?User $user = null): Coupon
    {
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->first();

        if ($coupon === null) {
            throw new InvalidCouponException('We could not find that voucher code.');
        }

        $this->coupons->validateForCart($coupon, $cart, $user);
        $cart->update(['coupon_id' => $coupon->id]);

        return $coupon;
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
    }

    private function availableStock(Product $product, ?ProductVariant $variant): int
    {
        if (! $product->track_inventory) {
            return 999;
        }

        return $variant !== null ? $variant->stock_quantity : $product->stock_quantity;
    }
}
