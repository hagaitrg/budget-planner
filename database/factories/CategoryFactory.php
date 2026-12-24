<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AllocationTemplate;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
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
            'template_id' => static fn (array $attributes): int => AllocationTemplate::factory()->create([
                'user_id' => $attributes['user_id'],
            ])->id,
            'name' => fake()->words(2, true),
            'is_active' => true,
        ];
    }

    public function forTemplate(AllocationTemplate $template): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $template->user_id,
            'template_id' => $template->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
