<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Combo;
use App\Models\User;

class ComboPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_content') || $user->can('manage_products'));
    }

    public function view(User $user, Combo $combo): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Combo $combo): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Combo $combo): bool
    {
        return $this->viewAny($user);
    }
}
