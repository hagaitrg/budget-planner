<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserNotificationPreference>
 */
class UserNotificationPreferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'weekly_balance_check_enabled' => false,
            'weekly_balance_check_day' => 0,
            'weekly_balance_check_hour' => 19,
            'unpaid_bills_enabled' => false,
            'budget_threshold_enabled' => false,
            'period_summary_enabled' => false,
            'payday_reminder_enabled' => false,
            'payday_day' => null,
            'include_amounts_in_email' => false,
        ];
    }

    public function allEnabled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'weekly_balance_check_enabled' => true,
            'unpaid_bills_enabled' => true,
            'budget_threshold_enabled' => true,
            'period_summary_enabled' => true,
            'payday_reminder_enabled' => true,
        ]);
    }
}
