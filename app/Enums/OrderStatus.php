<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Packed = 'packed';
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
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::Packed => 'Packed',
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
            self::Paid, self::Confirmed, self::Processing, self::Packed, self::PartiallyShipped => 'info',
            self::Shipped, self::Delivered => 'success',
            self::Cancelled, self::Refunded => 'danger',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::AwaitingPayment, self::Confirmed, self::Paid, self::Cancelled],
            self::AwaitingPayment => [self::Paid, self::Confirmed, self::Cancelled],
            self::Paid => [self::Confirmed, self::Processing, self::Packed, self::Shipped, self::Cancelled, self::Refunded],
            self::Confirmed => [self::Processing, self::Packed, self::Shipped, self::Cancelled, self::Refunded],
            self::Processing => [self::Packed, self::PartiallyShipped, self::Shipped, self::Cancelled, self::Refunded],
            self::Packed => [self::PartiallyShipped, self::Shipped, self::Cancelled, self::Refunded],
            self::PartiallyShipped => [self::Shipped, self::Delivered, self::Refunded],
            self::Shipped => [self::Delivered, self::Refunded],
            self::Delivered => [self::Refunded],
            self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
