<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryMovementReason: string
{
    case Sale = 'sale';
    case Restock = 'restock';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case ReservationRelease = 'reservation_release';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Sale',
            self::Restock => 'Restock',
            self::Return => 'Customer return',
            self::Adjustment => 'Manual adjustment',
            self::ReservationRelease => 'Reservation released',
        };
    }
}
