<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BlogPost;
use App\Models\User;

class BlogPostPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_content');
    }

    public function view(User $user, BlogPost $blogPost): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, BlogPost $blogPost): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, BlogPost $blogPost): bool
    {
        return $this->viewAny($user);
    }
}
