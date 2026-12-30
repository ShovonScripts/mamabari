<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;

class NewsletterSubscriberPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && ($user->can('manage_content') || $user->can('manage_customers') || $user->can('manage_settings'));
    }

    public function view(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NewsletterSubscriber $subscriber): bool
    {
        return false;
    }

    public function delete(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }
}
