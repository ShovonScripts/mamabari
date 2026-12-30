<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_products') || $user->can('manage_settings'));
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }
}
