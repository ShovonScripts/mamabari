<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case PartiallyShipped = 'partially_shipped';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::AwaitingPayment => 'Awaiting payment',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::PartiallyShipped => 'Partially dispatched',
            self::Shipped => 'Dispatched',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending, self::AwaitingPayment => 'warning',
            self::Paid, self::Processing, self::PartiallyShipped => 'info',
            self::Shipped, self::Delivered => 'success',
            self::Cancelled, self::Refunded => 'danger',
        };
    }
}
