<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllocationTemplate>
 */
class AllocationTemplateFactory extends Factory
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
            'name' => fake()->words(2, true),
            'type' => AllocationType::Fixed,
            'value' => 500_000,
            'is_bill' => false,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }

    public function fixed(int $amount = 500_000): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => AllocationType::Fixed,
            'value' => $amount,
        ]);
    }

    public function percent(int $basisPoints = 1_000): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => AllocationType::Percent,
            'value' => $basisPoints,
        ]);
    }

    public function remainder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => AllocationType::Remainder,
            'value' => 0,
        ]);
    }

    public function bill(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_bill' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
