<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FulfilmentStatus;
use App\Enums\InventoryMovementReason;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderShippedMail;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly InventoryService $inventory,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * Create a pending order from a basket, snapshot items & addresses, and reserve stock.
     *
     * @param  array<string, mixed>  $checkoutData
     */
    public function createFromCart(
        Cart $cart,
        ShippingMethod $shippingMethod,
        array $checkoutData,
        ?User $user = null,
        ?string $ipAddress = null,
    ): Order {
        $cart->loadMissing(['coupon', 'items.product', 'items.variant']);

        if ($cart->items->isEmpty()) {
            throw new RuntimeException('Your basket is empty.');
        }

        $order = DB::transaction(function () use ($cart, $shippingMethod, $checkoutData, $user, $ipAddress): Order {
            $calculated = $this->pricing->calculateCart($cart, $shippingMethod, $user);

            $order = Order::query()->create([
                'number' => $this->nextOrderNumber(),
                'user_id' => $user?->id,
                'email' => (string) $checkoutData['email'],
                'status' => OrderStatus::AwaitingPayment,
                'payment_status' => PaymentStatus::Pending,
                'fulfilment_status' => FulfilmentStatus::Unfulfilled,
                'currency' => 'GBP',
                'subtotal_pence' => $calculated['subtotal_pence'],
                'discount_pence' => $calculated['discount_pence'],
                'shipping_pence' => $calculated['shipping_pence'],
                'tax_pence' => $calculated['tax_pence'],
                'total_pence' => $calculated['total_pence'],
                'coupon_code' => $calculated['coupon_code'],
                'shipping_method_name' => $shippingMethod->name,
                'customer_note' => $checkoutData['customer_note'] ?? null,
                'placed_at' => now(),
                'ip_address' => $ipAddress,
                'marketing_consent' => (bool) ($checkoutData['marketing_consent'] ?? false),
            ]);

            foreach ($calculated['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'vendor_id' => $line['vendor_id'],
                    'name' => $line['name'],
                    'variant_label' => $line['variant_label'],
                    'sku' => $line['sku'],
                    'image_path' => $line['image_path'],
                    'quantity' => $line['quantity'],
                    'unit_price_pence' => $line['unit_price_pence'],
                    'discount_pence' => $line['discount_pence'],
                    'tax_rate_bps' => $line['tax_rate_bps'],
                    'tax_pence' => $line['tax_pence'],
                    'total_pence' => $line['total_pence'],
                ]);
            }

            /** @var array<string, mixed> $shippingAddress */
            $shippingAddress = $checkoutData['shipping_address'];
            $order->addresses()->create([
                'type' => 'shipping',
                'full_name' => (string) $shippingAddress['full_name'],
                'line_1' => (string) $shippingAddress['line_1'],
                'line_2' => $shippingAddress['line_2'] ?? null,
                'city' => (string) $shippingAddress['city'],
                'county' => $shippingAddress['county'] ?? null,
                'postcode' => (string) $shippingAddress['postcode'],
                'country_code' => 'GB',
                'phone' => $shippingAddress['phone'] ?? null,
            ]);

            /** @var array<string, mixed> $billingAddress */
            $billingAddress = $checkoutData['billing_address'] ?? $shippingAddress;
            $order->addresses()->create([
                'type' => 'billing',
                'full_name' => (string) $billingAddress['full_name'],
                'line_1' => (string) $billingAddress['line_1'],
                'line_2' => $billingAddress['line_2'] ?? null,
                'city' => (string) $billingAddress['city'],
                'county' => $billingAddress['county'] ?? null,
                'postcode' => (string) $billingAddress['postcode'],
                'country_code' => 'GB',
                'phone' => $billingAddress['phone'] ?? null,
            ]);

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::AwaitingPayment->value,
                'note' => 'Order placed; awaiting payment confirmation.',
                'user_id' => $user?->id,
            ]);

            // Reserve stock atomically with lockForUpdate()
            $this->inventory->reserveForOrder($order);

            // Record coupon usage atomically with lockForUpdate() to prevent limit races
            if ($cart->coupon !== null && $calculated['coupon_code'] !== null) {
                $lockedCoupon = Coupon::query()->whereKey($cart->coupon->id)->lockForUpdate()->first();

                if ($lockedCoupon === null || ! $lockedCoupon->is_active) {
                    throw new RuntimeException('This voucher code is no longer active.');
                }

                if ($lockedCoupon->usage_limit !== null && $lockedCoupon->used_count >= $lockedCoupon->usage_limit) {
                    throw new RuntimeException('This voucher code has reached its usage limit.');
                }

                CouponUsage::query()->create([
                    'coupon_id' => $lockedCoupon->id,
                    'user_id' => $user?->id,
                    'order_id' => $order->id,
                    'discount_pence' => $calculated['discount_pence'],
                ]);
                $lockedCoupon->increment('used_count');
            }

            return $order;
        });

        app(TelegramNotificationService::class)->sendOrderPlaced($order);

        return $order;
    }

    public function markPaid(Order $order): void
    {
        if ($order->payment_status === PaymentStatus::Succeeded) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $previous = $order->status->value;

            $order->update([
                'status' => OrderStatus::Paid,
                'payment_status' => PaymentStatus::Succeeded,
                'paid_at' => now(),
            ]);

            $order->statusHistories()->create([
                'from_status' => $previous,
                'to_status' => OrderStatus::Paid->value,
                'note' => 'Payment confirmed.',
                'notified_customer' => true,
            ]);

            $this->invoices->ensureInvoice($order);
        });

        Mail::to($order->email)->queue(new OrderConfirmationMail($order));
        app(TelegramNotificationService::class)->sendOrderPaid($order);
    }

    public function transitionStatus(Order $order, OrderStatus $newStatus, ?User $actor = null, ?string $note = null): void
    {
        $current = $order->status;
        if ($current === $newStatus) {
            return;
        }

        if (! $current->canTransitionTo($newStatus)) {
            throw new RuntimeException("Cannot transition order from {$current->label()} to {$newStatus->label()}.");
        }

        if ($newStatus === OrderStatus::Cancelled) {
            $this->cancel($order, $actor, $note);

            return;
        }

        DB::transaction(function () use ($order, $current, $newStatus, $actor, $note): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status === $newStatus) {
                return;
            }

            if (! $lockedOrder->status->canTransitionTo($newStatus)) {
                throw new RuntimeException("Cannot transition order from {$lockedOrder->status->label()} to {$newStatus->label()}.");
            }

            $updates = ['status' => $newStatus];
            if ($newStatus === OrderStatus::Delivered) {
                $updates['fulfilment_status'] = FulfilmentStatus::Fulfilled;
                $lockedOrder->shipments()->whereNull('delivered_at')->update(['delivered_at' => now()]);
            }

            $lockedOrder->update($updates);

            $lockedOrder->statusHistories()->create([
                'from_status' => $current->value,
                'to_status' => $newStatus->value,
                'note' => $note,
                'user_id' => $actor?->id,
            ]);
        });
    }

    public function cancel(Order $order, ?User $actor = null, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $actor, $note): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status === OrderStatus::Cancelled) {
                return;
            }

            if ($lockedOrder->payment_status === PaymentStatus::Succeeded) {
                throw new RuntimeException('Paid orders must be refunded rather than cancelled directly.');
            }

            $previous = $lockedOrder->status->value;

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $lockedOrder->statusHistories()->create([
                'from_status' => $previous,
                'to_status' => OrderStatus::Cancelled->value,
                'note' => $note ?? 'Order cancelled.',
                'user_id' => $actor?->id,
            ]);

            // Idempotent guard: only release reserved inventory once per order
            $alreadyReleased = InventoryMovement::query()
                ->where('reference_type', Order::class)
                ->where('reference_id', $lockedOrder->id)
                ->where('reason', InventoryMovementReason::ReservationRelease->value)
                ->exists();

            if (! $alreadyReleased) {
                $this->inventory->releaseForOrder($lockedOrder, $actor);
            }
        });
    }

    public function createShipment(
        Order $order,
        string $carrier,
        ?string $trackingNumber,
        ?string $trackingUrl,
        ?User $actor = null,
    ): Shipment {
        $shipment = DB::transaction(function () use ($order, $carrier, $trackingNumber, $trackingUrl, $actor): Shipment {
            $shipment = $order->shipments()->create([
                'carrier' => $carrier,
                'tracking_number' => $trackingNumber,
                'tracking_url' => $trackingUrl,
                'shipped_at' => now(),
            ]);

            foreach ($order->items as $item) {
                $shipment->items()->create([
                    'order_item_id' => $item->id,
                    'quantity' => $item->quantity,
                ]);
            }

            $previous = $order->status->value;
            $order->update([
                'status' => OrderStatus::Shipped,
                'fulfilment_status' => FulfilmentStatus::Fulfilled,
            ]);

            $order->statusHistories()->create([
                'from_status' => $previous,
                'to_status' => OrderStatus::Shipped->value,
                'note' => "Dispatched via {$carrier}".($trackingNumber ? " (Tracking: {$trackingNumber})" : ''),
                'user_id' => $actor?->id,
                'notified_customer' => true,
            ]);

            return $shipment;
        });

        Mail::to($order->email)->queue(new OrderShippedMail($order, $shipment));

        return $shipment;
    }

    public function issueRefund(
        Order $order,
        int $amountPence,
        ?string $reason = null,
        ?User $actor = null,
        bool $restock = false,
    ): Refund {
        /** @var Payment|null $payment */
        $payment = $order->payments()->where('status', PaymentStatus::Succeeded->value)->latest()->first();
        if ($payment === null) {
            throw new RuntimeException('No successful payment found for this order.');
        }

        $alreadyRefunded = (int) $order->refunds()->sum('amount_pence');
        $refundable = max(0, $payment->amount_pence - $alreadyRefunded);

        if ($amountPence <= 0 || $amountPence > $refundable) {
            throw new RuntimeException('Refund amount exceeds the refundable balance.');
        }

        $gateway = app(PaymentGateway::class);
        $result = $gateway->refund($payment, $amountPence, $reason);

        return DB::transaction(function () use ($order, $payment, $result, $reason, $actor, $alreadyRefunded, $restock): Refund {
            $refund = Refund::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'amount_pence' => $result->amountPence,
                'reason' => $reason,
                'provider_refund_id' => $result->providerRefundId,
                'status' => $result->status,
                'created_by' => $actor?->id,
            ]);

            $newTotalRefunded = $alreadyRefunded + $result->amountPence;
            $isFullRefund = $newTotalRefunded >= $payment->amount_pence;

            $order->update([
                'payment_status' => $isFullRefund ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
                'status' => $isFullRefund ? OrderStatus::Refunded : $order->status,
            ]);

            $order->statusHistories()->create([
                'from_status' => $order->status->value,
                'to_status' => $isFullRefund ? OrderStatus::Refunded->value : $order->status->value,
                'note' => 'Refund issued: '.Money::ofPence($result->amountPence)->format().($reason ? " ({$reason})" : ''),
                'user_id' => $actor?->id,
            ]);

            if ($restock) {
                $this->inventory->releaseForOrder($order, $actor);
            }

            return $refund;
        });
    }

    private function nextOrderNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "MB-{$year}-";
        $latest = Order::withTrashed()
            ->where('number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('number');

        $nextSeq = 1;
        if (is_string($latest) && str_starts_with($latest, $prefix)) {
            $nextSeq = ((int) substr($latest, strlen($prefix))) + 1;
        }

        return sprintf('%s%06d', $prefix, $nextSeq);
    }
}
