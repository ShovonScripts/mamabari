<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

abstract class BasePolicy
{
    use HandlesAuthorization;

    /**
     * Super admins bypass all policy checks.
     */
    public function before(User $user, string $ability): ?bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        return null;
    }

    protected function isStaff(User $user): bool
    {
        return method_exists($user, 'hasAnyRole') && $user->hasAnyRole(UserRole::staffRoles());
    }
}
