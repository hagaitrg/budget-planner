<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Enums\NotificationType;
use App\Models\NotificationDelivery;
use App\Models\Period;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordNotificationDelivery
{
    public function handle(
        User $user,
        NotificationType $type,
        string $dedupeKey,
        ?Period $period = null,
        ?CarbonImmutable $sentAt = null,
    ): ?NotificationDelivery {
        $normalizedKey = trim($dedupeKey);

        if ($normalizedKey === '') {
            throw new InvalidArgumentException('Notification dedupe key cannot be empty.');
        }

        if ($period !== null && $period->user_id !== $user->id) {
            throw new InvalidArgumentException('Notification period must belong to the target user.');
        }

        $resolvedSentAt = $sentAt ?? CarbonImmutable::now($user->timezone);

        try {
            return DB::transaction(static fn (): NotificationDelivery => $user->notificationDeliveries()->create([
                'period_id' => $period?->id,
                'notification_type' => $type,
                'dedupe_key' => $normalizedKey,
                'sent_at' => $resolvedSentAt,
            ]));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
