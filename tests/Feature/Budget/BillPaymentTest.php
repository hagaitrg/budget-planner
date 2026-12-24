<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\Period;
use App\Models\User;

test('paying a bill creates one bill payment transaction using planned or overridden amount', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create();
    $internet = Allocation::factory()->forPeriod($period)->bill()->create([
        'name' => 'Internet',
        'planned_amount' => 200_000,
    ]);
    $electricity = Allocation::factory()->forPeriod($period)->bill()->create([
        'name' => 'Listrik',
        'planned_amount' => 200_000,
    ]);

    $this->actingAs($user)
        ->post(route('allocations.pay', $internet))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('allocations.pay', $electricity), [
            'amount' => 215_000,
            'payment_method' => PaymentMethod::Qris->value,
            'note' => 'Token listrik',
        ])
        ->assertSessionHasNoErrors();

    $internetTx = $internet->transactions()->firstOrFail();
    $electricityTx = $electricity->transactions()->firstOrFail();

    expect($internetTx->type)->toBe(TransactionType::Expense)
        ->and($internetTx->amount)->toBe(200_000)
        ->and($internetTx->payment_method)->toBe(PaymentMethod::Transfer)
        ->and($internetTx->is_bill_payment)->toBeTrue()
        ->and($electricityTx->amount)->toBe(215_000)
        ->and($electricityTx->payment_method)->toBe(PaymentMethod::Qris)
        ->and($electricityTx->note)->toBe('Token listrik');
});

test('cannot pay the same bill twice and can repay after deleting the bill payment transaction', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create();
    $bill = Allocation::factory()->forPeriod($period)->bill()->create([
        'name' => 'Sewa Kost',
        'planned_amount' => 1_500_000,
    ]);

    $this->actingAs($user)
        ->post(route('allocations.pay', $bill))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('allocations.pay', $bill))
        ->assertSessionHasErrors('allocation');

    expect($bill->transactions()->count())->toBe(1);

    $payment = $bill->transactions()->firstOrFail();
    $this->actingAs($user)
        ->delete(route('transactions.destroy', $payment))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('allocations.pay', $bill))
        ->assertSessionHasNoErrors();

    expect($bill->transactions()->where('is_bill_payment', true)->count())->toBe(1);
});

test('forbids paying non-bill allocations, closed period bills, or another users bill', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $activePeriod = Period::factory()->for($owner)->active()->create(['start_date' => '2026-12-01']);
    $closedPeriod = Period::factory()->for($owner)->closed('2026-11-30')->create(['start_date' => '2026-11-01']);

    $activeBill = Allocation::factory()->forPeriod($activePeriod)->bill()->create();
    $regularAllocation = Allocation::factory()->forPeriod($activePeriod)->create();
    $closedBill = Allocation::factory()->forPeriod($closedPeriod)->bill()->create();

    $this->actingAs($owner)
        ->post(route('allocations.pay', $regularAllocation))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('allocations.pay', $closedBill))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('allocations.pay', $activeBill))
        ->assertForbidden();
});
