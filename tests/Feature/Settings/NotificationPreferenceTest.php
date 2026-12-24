<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\UserNotificationPreference;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when accessing notification settings', function () {
    $this->get(route('notifications.edit'))->assertRedirect(route('login'));
    $this->patch(route('notifications.update'), [])->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification notice', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('notifications.edit'))
        ->assertRedirect(route('verification.notice'));
});

test('verified user sees safe default notification preferences with minimal props', function () {
    $user = User::factory()->create(['timezone' => 'Asia/Makassar']);

    $this->actingAs($user)
        ->get(route('notifications.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Notifications')
            ->where('timezone', 'Asia/Makassar')
            ->where('preference', [
                'weekly_balance_check_enabled' => false,
                'weekly_balance_check_day' => 0,
                'weekly_balance_check_hour' => 19,
                'unpaid_bills_enabled' => false,
                'budget_threshold_enabled' => false,
                'period_summary_enabled' => false,
                'payday_reminder_enabled' => false,
                'payday_day' => null,
                'include_amounts_in_email' => false,
            ]),
        );

    expect(UserNotificationPreference::query()->where('user_id', $user->id)->count())->toBe(1);
});

test('verified user can update notification preferences including optional payday day', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('notifications.edit'))
        ->patch(route('notifications.update'), [
            'weekly_balance_check_enabled' => true,
            'weekly_balance_check_day' => 6,
            'weekly_balance_check_hour' => 20,
            'unpaid_bills_enabled' => true,
            'budget_threshold_enabled' => true,
            'period_summary_enabled' => true,
            'payday_reminder_enabled' => true,
            'payday_day' => 25,
            'include_amounts_in_email' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notifications.edit'));

    $preference = $user->notificationPreference()->firstOrFail();

    expect($preference->weekly_balance_check_enabled)->toBeTrue();
    expect($preference->weekly_balance_check_day)->toBe(6);
    expect($preference->weekly_balance_check_hour)->toBe(20);
    expect($preference->unpaid_bills_enabled)->toBeTrue();
    expect($preference->budget_threshold_enabled)->toBeTrue();
    expect($preference->period_summary_enabled)->toBeTrue();
    expect($preference->payday_reminder_enabled)->toBeTrue();
    expect($preference->payday_day)->toBe(25);
    expect($preference->include_amounts_in_email)->toBeTrue();

    $this->actingAs($user)
        ->patch(route('notifications.update'), [
            'weekly_balance_check_enabled' => false,
            'weekly_balance_check_day' => 0,
            'weekly_balance_check_hour' => 19,
            'unpaid_bills_enabled' => false,
            'budget_threshold_enabled' => false,
            'period_summary_enabled' => false,
            'payday_reminder_enabled' => true,
            'payday_day' => '',
            'include_amounts_in_email' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notifications.edit'));

    expect($preference->refresh()->payday_day)->toBeNull();
    expect($preference->include_amounts_in_email)->toBeFalse();
});

test('invalid notification preference payloads are rejected', function (array $override, string $errorField) {
    $user = User::factory()->create();

    $payload = array_merge([
        'weekly_balance_check_enabled' => false,
        'weekly_balance_check_day' => 0,
        'weekly_balance_check_hour' => 19,
        'unpaid_bills_enabled' => false,
        'budget_threshold_enabled' => false,
        'period_summary_enabled' => false,
        'payday_reminder_enabled' => false,
        'payday_day' => null,
        'include_amounts_in_email' => false,
    ], $override);

    $this->actingAs($user)
        ->from(route('notifications.edit'))
        ->patch(route('notifications.update'), $payload)
        ->assertSessionHasErrors($errorField)
        ->assertRedirect(route('notifications.edit'));
})->with([
    'day above 6' => [['weekly_balance_check_day' => 7], 'weekly_balance_check_day'],
    'day below 0' => [['weekly_balance_check_day' => -1], 'weekly_balance_check_day'],
    'hour above 23' => [['weekly_balance_check_hour' => 24], 'weekly_balance_check_hour'],
    'payday_day 0' => [['payday_day' => 0], 'payday_day'],
    'payday_day 32' => [['payday_day' => 32], 'payday_day'],
    'non-boolean flag' => [['unpaid_bills_enabled' => 'yes'], 'unpaid_bills_enabled'],
]);

test('updating notification preferences is isolated per user', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $preferenceB = UserNotificationPreference::factory()->create(['user_id' => $userB->id]);

    $this->actingAs($userA)
        ->patch(route('notifications.update'), [
            'user_id' => $userB->id,
            'weekly_balance_check_enabled' => true,
            'weekly_balance_check_day' => 3,
            'weekly_balance_check_hour' => 8,
            'unpaid_bills_enabled' => true,
            'budget_threshold_enabled' => true,
            'period_summary_enabled' => true,
            'payday_reminder_enabled' => true,
            'payday_day' => 28,
            'include_amounts_in_email' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notifications.edit'));

    $preferenceB->refresh();

    expect($preferenceB->weekly_balance_check_enabled)->toBeFalse();
    expect($preferenceB->include_amounts_in_email)->toBeFalse();
    expect($userA->notificationPreference()->firstOrFail()->weekly_balance_check_enabled)->toBeTrue();
});
