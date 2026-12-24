<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BalanceCheck;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BalanceCheck>
 */
class BalanceCheckFactory extends Factory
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
            'period_id' => static fn (array $attributes): int => Period::factory()->create([
                'user_id' => $attributes['user_id'],
            ])->id,
            'actual_balance' => 3_000_000,
            'expected_balance' => 3_000_000,
            'checked_at' => now(),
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
