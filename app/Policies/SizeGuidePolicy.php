<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SizeGuide;
use App\Models\User;

class SizeGuidePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_products') || $user->can('manage_content'));
    }

    public function view(User $user, SizeGuide $sizeGuide): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SizeGuide $sizeGuide): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, SizeGuide $sizeGuide): bool
    {
        return $this->viewAny($user);
    }
}
