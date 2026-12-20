<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TaxClass;
use App\Models\User;

class TaxClassPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }

    public function view(User $user, TaxClass $taxClass): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TaxClass $taxClass): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, TaxClass $taxClass): bool
    {
        return $this->viewAny($user);
    }
}
