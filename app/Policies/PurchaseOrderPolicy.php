<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_products') || $user->can('manage_settings'));
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }
}
