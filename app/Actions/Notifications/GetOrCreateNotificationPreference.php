<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class GetOrCreateNotificationPreference
{
    public function handle(User $user): UserNotificationPreference
    {
        $existing = $user->notificationPreference()->first();

        if ($existing !== null) {
            return $existing;
        }

        try {
            return DB::transaction(static fn (): UserNotificationPreference => $user->notificationPreference()->create([]));
        } catch (UniqueConstraintViolationException) {
            return $user->notificationPreference()->firstOrFail();
        }
    }
}
