<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\AllocationTemplate;
use App\Models\Category;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('user can record expense by allocation or category, income, and adjustment', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create();
    $allocation = Allocation::factory()->forPeriod($period)->create(['planned_amount' => 500_000]);
    $category = Category::factory()->create([
        'user_id' => $user->id,
        'template_id' => $allocation->template_id,
        'name' => 'Makan',
    ]);

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 100_000,
            'allocation_id' => $allocation->id,
            'payment_method' => PaymentMethod::Qris->value,
            'occurred_on' => '2026-12-10',
            'note' => 'Belanja',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 50_000,
            'category_id' => $category->id,
            'payment_method' => PaymentMethod::Ewallet->value,
            'occurred_on' => '2026-12-11',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Income->value,
            'amount' => 200_000,
            'payment_method' => PaymentMethod::Transfer->value,
            'occurred_on' => '2026-12-12',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Adjustment->value,
            'amount' => -25_000,
            'note' => 'Tidak diketahui',
        ])
        ->assertSessionHasNoErrors();

    expect($user->transactions()->count())->toBe(4);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/Index', shouldExist: false)
            ->has('transactions', 4)
            ->where('lastPaymentMethod', PaymentMethod::Transfer->value),
        );
});

test('expense exceeding planned amount still saves and flashes overbudget warning', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create();
    $allocation = Allocation::factory()->forPeriod($period)->create(['planned_amount' => 100_000]);

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 150_000,
            'allocation_id' => $allocation->id,
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.type', 'warning');

    expect((int) $allocation->transactions()->sum('amount'))->toBe(150_000);
});

test('rejects category whose template is not present in the active period snapshot', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create();
    Allocation::factory()->forPeriod($period)->create();

    $newTemplate = AllocationTemplate::factory()->for($user)->create();
    $newCategory = Category::factory()->forTemplate($newTemplate)->create(['name' => 'Baru']);

    $this->actingAs($user)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 20_000,
            'category_id' => $newCategory->id,
            'payment_method' => PaymentMethod::Qris->value,
        ])
        ->assertSessionHasErrors('category_id');

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/Index', shouldExist: false)
            ->has('categories', 0),
        );
});

test('user can update and delete active period transactions but not closed period transactions', function () {
    $user = User::factory()->create();
    $closedPeriod = Period::factory()->for($user)->closed('2026-11-30')->create(['start_date' => '2026-11-01']);
    $activePeriod = Period::factory()->for($user)->active()->create(['start_date' => '2026-12-01']);

    $closedAllocation = Allocation::factory()->forPeriod($closedPeriod)->create();
    $activeAllocation = Allocation::factory()->forPeriod($activePeriod)->create(['planned_amount' => 200_000]);

    $closedTransaction = Transaction::factory()->forAllocation($closedAllocation)->create();
    $activeTransaction = Transaction::factory()->forAllocation($activeAllocation)->create(['amount' => 50_000]);

    $this->actingAs($user)
        ->patch(route('transactions.update', $activeTransaction), [
            'amount' => 80_000,
            'payment_method' => PaymentMethod::Qris->value,
            'note' => 'Updated',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('transactions.index'));

    expect($activeTransaction->refresh()->amount)->toBe(80_000)
        ->and($activeTransaction->note)->toBe('Updated');

    $this->actingAs($user)
        ->patch(route('transactions.update', $closedTransaction), [
            'amount' => 10_000,
            'payment_method' => PaymentMethod::Qris->value,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('transactions.destroy', $closedTransaction))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('transactions.destroy', $activeTransaction))
        ->assertRedirect(route('transactions.index'));

    expect($activeTransaction->fresh())->toBeNull();
});

test('user cannot tamper with another users transaction, allocation, or category', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerPeriod = Period::factory()->for($owner)->active()->create();
    $ownerAllocation = Allocation::factory()->forPeriod($ownerPeriod)->create();
    $ownerCategory = Category::factory()->create([
        'user_id' => $owner->id,
        'template_id' => $ownerAllocation->template_id,
    ]);
    $ownerTransaction = Transaction::factory()->forAllocation($ownerAllocation)->create();

    $intruderPeriod = Period::factory()->for($intruder)->active()->create();
    Allocation::factory()->forPeriod($intruderPeriod)->create();

    $this->actingAs($intruder)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 25_000,
            'allocation_id' => $ownerAllocation->id,
            'payment_method' => PaymentMethod::Qris->value,
        ])
        ->assertSessionHasErrors('allocation_id');

    $this->actingAs($intruder)
        ->post(route('transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 25_000,
            'category_id' => $ownerCategory->id,
            'payment_method' => PaymentMethod::Qris->value,
        ])
        ->assertSessionHasErrors('category_id');

    $this->actingAs($intruder)
        ->patch(route('transactions.update', $ownerTransaction), [
            'amount' => 1_000,
            'payment_method' => PaymentMethod::Qris->value,
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('transactions.destroy', $ownerTransaction))
        ->assertForbidden();
});
