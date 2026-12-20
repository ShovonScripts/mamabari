<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShippingZone;
use App\Models\User;

class ShippingZonePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_shipping');
    }

    public function view(User $user, ShippingZone $zone): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ShippingZone $zone): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ShippingZone $zone): bool
    {
        return $this->viewAny($user);
    }
}
