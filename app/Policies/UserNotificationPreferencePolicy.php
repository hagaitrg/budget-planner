<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UserNotificationPreference;

class UserNotificationPreferencePolicy
{
    public function view(User $user, UserNotificationPreference $preference): bool
    {
        return $preference->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, UserNotificationPreference $preference): bool
    {
        return $preference->user_id === $user->id;
    }

    public function delete(User $user, UserNotificationPreference $preference): bool
    {
        return false;
    }
}
