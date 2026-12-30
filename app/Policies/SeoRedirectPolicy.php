<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SeoRedirect;
use App\Models\User;

class SeoRedirectPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_settings') || $user->can('manage_content'));
    }

    public function view(User $user, SeoRedirect $seoRedirect): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, SeoRedirect $seoRedirect): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, SeoRedirect $seoRedirect): bool
    {
        return $this->viewAny($user);
    }
}
