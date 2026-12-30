<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Banner;
use App\Models\User;

class BannerPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_content');
    }

    public function view(User $user, Banner $banner): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Banner $banner): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Banner $banner): bool
    {
        return $this->viewAny($user);
    }
}
