<?php

declare(strict_types=1);

use App\Actions\Notifications\GetOrCreateNotificationPreference;
use App\Actions\Notifications\RecordNotificationDelivery;
use App\Actions\Notifications\UpdateNotificationPreference;
use App\Enums\NotificationType;
use App\Models\NotificationDelivery;
use App\Models\Period;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

test('get or create notification preference returns safe opt-in defaults idempotently', function () {
    $user = User::factory()->create();
    $action = app(GetOrCreateNotificationPreference::class);

    $first = $action->handle($user);
    $second = $action->handle($user);

    expect($second->id)->toBe($first->id);
    expect($first->user_id)->toBe($user->id);
    expect($first->weekly_balance_check_enabled)->toBeFalse();
    expect($first->weekly_balance_check_day)->toBe(0);
    expect($first->weekly_balance_check_hour)->toBe(19);
    expect($first->unpaid_bills_enabled)->toBeFalse();
    expect($first->budget_threshold_enabled)->toBeFalse();
    expect($first->period_summary_enabled)->toBeFalse();
    expect($first->payday_reminder_enabled)->toBeFalse();
    expect($first->payday_day)->toBeNull();
    expect($first->include_amounts_in_email)->toBeFalse();
    expect(UserNotificationPreference::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('update notification preference persists settings without transferring ownership', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $action = app(UpdateNotificationPreference::class);

    $updated = $action->handle($userA, [
        'weekly_balance_check_enabled' => true,
        'weekly_balance_check_day' => 5,
        'weekly_balance_check_hour' => 20,
        'unpaid_bills_enabled' => true,
        'budget_threshold_enabled' => true,
        'period_summary_enabled' => false,
        'payday_reminder_enabled' => true,
        'payday_day' => 25,
        'include_amounts_in_email' => true,
    ]);

    expect($updated->user_id)->toBe($userA->id);
    expect($updated->weekly_balance_check_enabled)->toBeTrue();
    expect($updated->weekly_balance_check_day)->toBe(5);
    expect($updated->weekly_balance_check_hour)->toBe(20);
    expect($updated->unpaid_bills_enabled)->toBeTrue();
    expect($updated->budget_threshold_enabled)->toBeTrue();
    expect($updated->period_summary_enabled)->toBeFalse();
    expect($updated->payday_reminder_enabled)->toBeTrue();
    expect($updated->payday_day)->toBe(25);
    expect($updated->include_amounts_in_email)->toBeTrue();
    expect($userB->notificationPreference()->exists())->toBeFalse();
});

test('record notification delivery is idempotent with and without period', function () {
    $user = User::factory()->create();
    $period = Period::factory()->create(['user_id' => $user->id]);
    $action = app(RecordNotificationDelivery::class);
    $sentAt = CarbonImmutable::parse('2026-12-24 19:00:00', 'Asia/Jakarta');

    $firstWithPeriod = $action->handle($user, NotificationType::BudgetThreshold, ' alloc-1:80 ', $period, $sentAt);
    $duplicateWithPeriod = $action->handle($user, NotificationType::BudgetThreshold, 'alloc-1:80', $period, $sentAt);
    $differentKey = $action->handle($user, NotificationType::BudgetThreshold, 'alloc-1:100', $period, $sentAt);

    expect($firstWithPeriod)->toBeInstanceOf(NotificationDelivery::class);
    expect($firstWithPeriod?->dedupe_key)->toBe('alloc-1:80');
    expect($duplicateWithPeriod)->toBeNull();
    expect($differentKey)->toBeInstanceOf(NotificationDelivery::class);

    $firstWithoutPeriod = $action->handle($user, NotificationType::PaydayReminder, '2026-12', null, $sentAt);
    $duplicateWithoutPeriod = $action->handle($user, NotificationType::PaydayReminder, '2026-12', null, $sentAt);

    expect($firstWithoutPeriod)->toBeInstanceOf(NotificationDelivery::class);
    expect($duplicateWithoutPeriod)->toBeNull();
});

test('record notification delivery allows same dedupe_key for different users', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $action = app(RecordNotificationDelivery::class);

    $deliveryA = $action->handle($userA, NotificationType::WeeklyBalanceCheck, '2026-W52');
    $deliveryB = $action->handle($userB, NotificationType::WeeklyBalanceCheck, '2026-W52');

    expect($deliveryA)->toBeInstanceOf(NotificationDelivery::class);
    expect($deliveryB)->toBeInstanceOf(NotificationDelivery::class);
});

test('record notification delivery rejects blank key and cross-user period', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $periodB = Period::factory()->create(['user_id' => $userB->id]);
    $action = app(RecordNotificationDelivery::class);

    expect(fn () => $action->handle($userA, NotificationType::PaydayReminder, '   '))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $action->handle($userA, NotificationType::UnpaidBills, 'h+3', $periodB))
        ->toThrow(InvalidArgumentException::class);
});

test('record notification delivery handles duplicates safely inside an outer transaction', function () {
    $user = User::factory()->create();
    $period = Period::factory()->create(['user_id' => $user->id]);
    $action = app(RecordNotificationDelivery::class);

    $result = DB::transaction(static function () use ($action, $user, $period): array {
        $first = $action->handle($user, NotificationType::PeriodSummary, 'closed', $period);
        $second = $action->handle($user, NotificationType::PeriodSummary, 'closed', $period);
        $count = NotificationDelivery::query()->where('user_id', $user->id)->count();

        return ['first' => $first, 'second' => $second, 'count' => $count];
    });

    expect($result['first'])->toBeInstanceOf(NotificationDelivery::class);
    expect($result['second'])->toBeNull();
    expect($result['count'])->toBe(1);
});
