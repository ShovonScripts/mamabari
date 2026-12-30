<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user)
            && ($user->can('manage_customers') || $user->can('manage_content') || $user->can('manage_products'));
    }

    public function view(User $user, Review $review): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Review $review): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->isStaff($user) && ($user->can('manage_content') || $user->can('manage_settings'));
    }
}
