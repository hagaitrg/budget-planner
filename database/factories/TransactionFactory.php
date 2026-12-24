<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\Category;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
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
            'allocation_id' => static fn (array $attributes): int => Allocation::factory()->create([
                'user_id' => $attributes['user_id'],
                'period_id' => $attributes['period_id'],
            ])->id,
            'category_id' => null,
            'type' => TransactionType::Expense,
            'amount' => 50_000,
            'payment_method' => PaymentMethod::Qris,
            'occurred_on' => '2026-12-10',
            'note' => null,
            'is_bill_payment' => false,
        ];
    }

    public function forPeriod(Period $period): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $period->user_id,
            'period_id' => $period->id,
        ]);
    }

    public function forAllocation(Allocation $allocation): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $allocation->user_id,
            'period_id' => $allocation->period_id,
            'allocation_id' => $allocation->id,
        ]);
    }

    public function forCategory(Category $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'category_id' => $category->id,
        ]);
    }

    public function income(int $amount = 500_000): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TransactionType::Income,
            'allocation_id' => null,
            'category_id' => null,
            'amount' => $amount,
            'payment_method' => PaymentMethod::Transfer,
            'is_bill_payment' => false,
        ]);
    }

    public function adjustment(int $amount = -50_000): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TransactionType::Adjustment,
            'allocation_id' => null,
            'category_id' => null,
            'amount' => $amount,
            'payment_method' => null,
            'note' => 'Tidak diketahui',
            'is_bill_payment' => false,
        ]);
    }

    public function billPayment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TransactionType::Expense,
            'is_bill_payment' => true,
        ]);
    }
}
