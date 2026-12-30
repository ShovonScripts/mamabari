<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CleanupAbandonedOrdersAndCarts extends Command
{
    protected $signature = 'mamabari:cleanup-abandoned
                            {--order-minutes= : Minutes before unpaid orders expire (defaults to setting or 60)}
                            {--cart-days=14 : Days before inactive guest carts are pruned}';

    protected $description = 'Cancel expired awaiting_payment orders (releasing reserved stock) and prune stale guest carts.';

    public function handle(OrderService $orderService, SettingsService $settings): int
    {
        $orderMinutesOption = $this->option('order-minutes');
        $defaultMinutes = $settings->get('abandoned_order_timeout_minutes', 60);
        $orderMinutes = is_numeric($orderMinutesOption)
            ? max(5, (int) $orderMinutesOption)
            : (is_numeric($defaultMinutes) ? max(5, (int) $defaultMinutes) : 60);

        $cartDays = max(1, (int) $this->option('cart-days'));
        $orderCutoff = now()->subMinutes($orderMinutes);
        $cartCutoff = now()->subDays($cartDays);

        $expiredOrders = Order::query()
            ->where('status', OrderStatus::AwaitingPayment->value)
            ->where('payment_status', '!=', PaymentStatus::Succeeded->value)
            ->where('placed_at', '<=', $orderCutoff)
            ->get();

        $cancelledCount = 0;

        foreach ($expiredOrders as $order) {
            try {
                $orderService->cancel(
                    order: $order,
                    actor: null,
                    note: "Automatically cancelled after {$orderMinutes} minutes without payment confirmation.",
                );
                $cancelledCount++;
            } catch (Throwable $e) {
                Log::warning('Failed to cancel abandoned order', [
                    'order_id' => $order->id,
                    'order_number' => $order->number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Only prune guest carts (user_id IS NULL) that have expired or gone stale
        $prunedCarts = Cart::query()
            ->whereNull('user_id')
            ->where(function ($query) use ($cartCutoff): void {
                $query->where('updated_at', '<=', $cartCutoff)
                    ->orWhere(function ($q): void {
                        $q->whereNotNull('expires_at')->where('expires_at', '<=', now());
                    });
            })
            ->delete();

        $this->info("Cancelled {$cancelledCount} abandoned order(s) and pruned {$prunedCarts} stale guest cart(s).");

        return self::SUCCESS;
    }
}
