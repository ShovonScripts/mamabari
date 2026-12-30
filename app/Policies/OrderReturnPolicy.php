<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\OrderReturn;
use App\Models\User;

class OrderReturnPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_orders');
    }

    public function view(User $user, OrderReturn $orderReturn): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, OrderReturn $orderReturn): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, OrderReturn $orderReturn): bool
    {
        return false;
    }

    public function refund(User $user, OrderReturn $orderReturn): bool
    {
        return $this->isStaff($user) && $user->can('refund_orders');
    }
}
