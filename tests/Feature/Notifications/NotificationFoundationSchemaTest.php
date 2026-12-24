<?php

declare(strict_types=1);

use App\Enums\NotificationType;
use App\Models\NotificationDelivery;
use App\Models\Period;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('user notification preference enforces unique user_id and defaults safely', function () {
    $user = User::factory()->create();
    $preference = $user->notificationPreference()->create([]);

    expect($preference->weekly_balance_check_enabled)->toBeFalse();
    expect($preference->weekly_balance_check_day)->toBe(0);
    expect($preference->weekly_balance_check_hour)->toBe(19);
    expect($preference->unpaid_bills_enabled)->toBeFalse();
    expect($preference->budget_threshold_enabled)->toBeFalse();
    expect($preference->period_summary_enabled)->toBeFalse();
    expect($preference->payday_reminder_enabled)->toBeFalse();
    expect($preference->payday_day)->toBeNull();
    expect($preference->include_amounts_in_email)->toBeFalse();

    expect(fn () => UserNotificationPreference::factory()->create(['user_id' => $user->id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('user notification preference enforces PostgreSQL check constraints', function (string $column, int $invalidValue) {
    $user = User::factory()->create();

    expect(fn () => DB::table('user_notification_preferences')->insert([
        'user_id' => $user->id,
        $column => $invalidValue,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
})->with([
    'day below 0' => ['weekly_balance_check_day', -1],
    'day above 6' => ['weekly_balance_check_day', 7],
    'hour below 0' => ['weekly_balance_check_hour', -1],
    'hour above 23' => ['weekly_balance_check_hour', 24],
    'payday_day 0' => ['payday_day', 0],
    'payday_day 32' => ['payday_day', 32],
]);

test('notification delivery enforces composite foreign key across users', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $periodB = Period::factory()->create(['user_id' => $userB->id]);

    expect(fn () => DB::table('notification_deliveries')->insert([
        'user_id' => $userA->id,
        'period_id' => $periodB->id,
        'notification_type' => NotificationType::UnpaidBills->value,
        'dedupe_key' => 'h+3',
        'sent_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('notification delivery allows null period_id and rejects invalid type or blank dedupe_key', function () {
    $user = User::factory()->create();

    $delivery = NotificationDelivery::factory()->create([
        'user_id' => $user->id,
        'period_id' => null,
        'notification_type' => NotificationType::PaydayReminder,
        'dedupe_key' => '2026-12',
    ]);

    expect($delivery->period_id)->toBeNull();
    expect($delivery->notification_type)->toBe(NotificationType::PaydayReminder);

    expect(fn () => DB::transaction(static fn () => DB::table('notification_deliveries')->insert([
        'user_id' => $user->id,
        'period_id' => null,
        'notification_type' => 'unknown_type',
        'dedupe_key' => '2026-12-other',
        'sent_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(static fn () => DB::table('notification_deliveries')->insert([
        'user_id' => $user->id,
        'period_id' => null,
        'notification_type' => NotificationType::PaydayReminder->value,
        'dedupe_key' => '   ',
        'sent_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);
});

test('notification delivery rejects duplicates with period_id', function () {
    $user = User::factory()->create();
    $period = Period::factory()->create(['user_id' => $user->id]);

    NotificationDelivery::factory()->forPeriod($period)->create([
        'notification_type' => NotificationType::BudgetThreshold,
        'dedupe_key' => 'alloc-1:80',
    ]);

    expect(fn () => DB::transaction(static fn () => NotificationDelivery::factory()->forPeriod($period)->create([
        'notification_type' => NotificationType::BudgetThreshold,
        'dedupe_key' => 'alloc-1:80',
    ])))->toThrow(UniqueConstraintViolationException::class);
});

test('notification delivery rejects duplicates without period_id', function () {
    $user = User::factory()->create();

    NotificationDelivery::factory()->create([
        'user_id' => $user->id,
        'period_id' => null,
        'notification_type' => NotificationType::PaydayReminder,
        'dedupe_key' => '2026-12',
    ]);

    expect(fn () => DB::transaction(static fn () => NotificationDelivery::factory()->create([
        'user_id' => $user->id,
        'period_id' => null,
        'notification_type' => NotificationType::PaydayReminder,
        'dedupe_key' => '2026-12',
    ])))->toThrow(UniqueConstraintViolationException::class);
});

test('notification preference and delivery policies isolate users', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $preferenceA = UserNotificationPreference::factory()->create(['user_id' => $userA->id]);
    $deliveryA = NotificationDelivery::factory()->create(['user_id' => $userA->id]);

    expect($userA->can('view', $preferenceA))->toBeTrue();
    expect($userA->can('update', $preferenceA))->toBeTrue();
    expect($userA->can('create', UserNotificationPreference::class))->toBeTrue();
    expect($userA->can('delete', $preferenceA))->toBeFalse();

    expect($userB->can('view', $preferenceA))->toBeFalse();
    expect($userB->can('update', $preferenceA))->toBeFalse();

    expect($userA->can('viewAny', NotificationDelivery::class))->toBeTrue();
    expect($userA->can('view', $deliveryA))->toBeTrue();
    expect($userA->can('create', NotificationDelivery::class))->toBeFalse();
    expect($userA->can('update', $deliveryA))->toBeFalse();
    expect($userA->can('delete', $deliveryA))->toBeFalse();

    expect($userB->can('view', $deliveryA))->toBeFalse();
});
