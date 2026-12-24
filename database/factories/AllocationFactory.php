<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AllocationType;
use App\Models\Allocation;
use App\Models\AllocationTemplate;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Allocation>
 */
class AllocationFactory extends Factory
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
            'template_id' => static fn (array $attributes): int => AllocationTemplate::factory()->create([
                'user_id' => $attributes['user_id'],
            ])->id,
            'name' => fake()->words(2, true),
            'type' => AllocationType::Fixed,
            'value' => 500_000,
            'planned_amount' => 500_000,
            'is_bill' => false,
            'sort_order' => 1,
        ];
    }

    public function forPeriod(Period $period): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $period->user_id,
            'period_id' => $period->id,
        ]);
    }

    public function fromTemplate(AllocationTemplate $template): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $template->user_id,
            'template_id' => $template->id,
            'name' => $template->name,
            'type' => $template->type,
            'value' => $template->value,
            'is_bill' => $template->is_bill,
            'sort_order' => $template->sort_order,
        ]);
    }

    public function bill(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_bill' => true,
        ]);
    }
}
