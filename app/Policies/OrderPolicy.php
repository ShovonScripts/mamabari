<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_orders');
    }

    public function view(User $user, Order $order): bool
    {
        if ($this->isStaff($user) && $user->can('manage_orders')) {
            return true;
        }

        return $order->user_id !== null && $order->user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        return $this->isStaff($user) && $user->can('manage_orders');
    }

    public function refund(User $user, Order $order): bool
    {
        return $this->isStaff($user) && $user->can('refund_orders');
    }
}
