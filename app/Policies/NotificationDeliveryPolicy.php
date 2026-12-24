<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NotificationDelivery;
use App\Models\User;

class NotificationDeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, NotificationDelivery $delivery): bool
    {
        return $delivery->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NotificationDelivery $delivery): bool
    {
        return false;
    }

    public function delete(User $user, NotificationDelivery $delivery): bool
    {
        return false;
    }
}
