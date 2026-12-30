<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_users') || $user->can('manage_customers'));
    }

    public function view(User $user, User $model): bool
    {
        if ($this->isStaff($user) && $user->can('manage_users')) {
            return true;
        }

        if ($this->isStaff($user) && $user->can('manage_customers')) {
            return ! $model->hasAnyRole(UserRole::staffRoles());
        }

        return $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_users');
    }

    public function update(User $user, User $model): bool
    {
        if (! $this->isStaff($user) || ! $user->can('manage_users')) {
            return false;
        }

        // Non-super-admins cannot modify super_admin accounts
        if ($model->hasRole(UserRole::SuperAdmin->value) && ! $user->hasRole(UserRole::SuperAdmin->value)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, User $model): bool
    {
        if (! $this->isStaff($user) || ! $user->can('manage_users')) {
            return false;
        }

        if ($user->id === $model->id) {
            return false;
        }

        if ($model->hasRole(UserRole::SuperAdmin->value)) {
            return false;
        }

        return true;
    }
}
