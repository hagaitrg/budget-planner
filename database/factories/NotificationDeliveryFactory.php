<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\NotificationDelivery;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationDelivery>
 */
class NotificationDeliveryFactory extends Factory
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
            'period_id' => null,
            'notification_type' => NotificationType::WeeklyBalanceCheck,
            'dedupe_key' => '2026-W52',
            'sent_at' => now(),
        ];
    }

    public function forPeriod(Period $period): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $period->user_id,
            'period_id' => $period->id,
        ]);
    }
}
