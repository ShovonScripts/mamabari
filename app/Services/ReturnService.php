<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Mail\ReturnStatusMail;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class ReturnService
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * @param  list<array{order_item_id: int, quantity: int}>  $items
     */
    public function requestReturn(
        Order $order,
        ?User $user,
        string $reason,
        ?string $customerComment,
        array $items,
    ): OrderReturn {
        if (in_array($order->status, [OrderStatus::AwaitingPayment, OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
            throw new RuntimeException('This order is not eligible for a return request.');
        }

        $hasOpenReturn = $order->returns()
            ->whereIn('status', [
                ReturnStatus::Requested->value,
                ReturnStatus::Approved->value,
                ReturnStatus::Received->value,
            ])
            ->exists();

        if ($hasOpenReturn) {
            throw new RuntimeException('A return request is already open for this order.');
        }

        $return = DB::transaction(function () use ($order, $user, $reason, $customerComment, $items): OrderReturn {
            $return = $order->returns()->create([
                'user_id' => $user?->id,
                'status' => ReturnStatus::Requested,
                'reason' => $reason,
                'customer_comment' => $customerComment,
            ]);

            foreach ($items as $line) {
                $return->items()->create([
                    'order_item_id' => $line['order_item_id'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return $return;
        });

        Mail::to($order->email)->queue(new ReturnStatusMail($order, $return));

        return $return;
    }

    public function updateStatus(OrderReturn $return, ReturnStatus $status, ?string $adminNote = null): void
    {
        $return->update([
            'status' => $status,
            'admin_note' => $adminNote ?? $return->admin_note,
        ]);

        $return->loadMissing('order');
        Mail::to($return->order->email)->queue(new ReturnStatusMail($return->order, $return));
    }

    public function refundReturn(OrderReturn $return, int $amountPence, ?User $actor = null, bool $restock = false): void
    {
        $return->loadMissing('order');

        if ($return->status === ReturnStatus::Refunded) {
            throw new RuntimeException('This return has already been refunded.');
        }

        if ($return->order->refunds()->where('return_id', $return->id)->exists()) {
            throw new RuntimeException('A refund has already been issued for this return request.');
        }

        $refund = $this->orderService->issueRefund(
            order: $return->order,
            amountPence: $amountPence,
            reason: "Return #{$return->id}: {$return->reason}",
            actor: $actor,
            restock: $restock,
        );

        $refund->update(['return_id' => $return->id]);

        $this->updateStatus($return, ReturnStatus::Refunded);
    }
}
