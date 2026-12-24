<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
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
            'start_date' => '2026-12-01',
            'end_date' => null,
            'salary' => 10_000_000,
            'opening_balance' => 0,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'end_date' => null,
        ]);
    }

    public function closed(string $endDate = '2026-12-31'): static
    {
        return $this->state(fn (array $attributes): array => [
            'end_date' => $endDate,
        ]);
    }
}
