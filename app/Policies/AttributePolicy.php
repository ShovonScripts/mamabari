<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Attribute;
use App\Models\User;

class AttributePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_products');
    }

    public function view(User $user, Attribute $attribute): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Attribute $attribute): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Attribute $attribute): bool
    {
        return $this->viewAny($user);
    }
}
