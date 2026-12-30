<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WebhookEvent;

class WebhookEventPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) && $user->can('manage_settings');
    }

    public function view(User $user, WebhookEvent $webhookEvent): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, WebhookEvent $webhookEvent): bool
    {
        return false;
    }

    public function delete(User $user, WebhookEvent $webhookEvent): bool
    {
        return false;
    }
}
