<?php

declare(strict_types=1);

use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\BalanceCheck;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('balanced check saves record and creates no adjustment even when requested', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create([
        'salary' => 5_000_000,
        'opening_balance' => 500_000,
    ]);
    $allocation = Allocation::factory()->forPeriod($period)->create();
    Transaction::factory()->forAllocation($allocation)->create(['amount' => 1_500_000]);

    $this->actingAs($user)
        ->post(route('balance-checks.store'), [
            'actual_balance' => 4_000_000,
            'create_adjustment' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('balance-checks.index'));

    expect($user->balanceChecks()->count())->toBe(1)
        ->and($user->transactions()->where('type', TransactionType::Adjustment)->count())->toBe(0);
});

test('unbalanced check optionally creates an unknown adjustment that reconciles future expected balance', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->active()->create([
        'salary' => 5_000_000,
        'opening_balance' => 0,
    ]);
    $allocation = Allocation::factory()->forPeriod($period)->create();
    Transaction::factory()->forAllocation($allocation)->create(['amount' => 2_000_000]);

    $this->actingAs($user)
        ->post(route('balance-checks.store'), [
            'actual_balance' => 2_900_000,
            'create_adjustment' => false,
        ])
        ->assertSessionHasNoErrors();

    expect($user->transactions()->where('type', TransactionType::Adjustment)->count())->toBe(0);

    $this->actingAs($user)
        ->post(route('balance-checks.store'), [
            'actual_balance' => 2_900_000,
            'create_adjustment' => true,
        ])
        ->assertSessionHasNoErrors();

    $adjustment = $user->transactions()->where('type', TransactionType::Adjustment)->firstOrFail();

    expect($adjustment->amount)->toBe(-100_000)
        ->and($adjustment->payment_method)->toBeNull()
        ->and($adjustment->note)->toBe('Tidak diketahui');

    $this->actingAs($user)
        ->get(route('balance-checks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('balance-checks/Index', shouldExist: false)
            ->where('expectedBalance', 2_900_000)
            ->has('checks', 2),
        );
});

test('rejects balance check when user has no active period and isolates balance check history', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $ownerPeriod = Period::factory()->for($owner)->active()->create(['salary' => 5_000_000]);
    BalanceCheck::factory()->forPeriod($ownerPeriod)->create();

    $this->actingAs($otherUser)
        ->from(route('balance-checks.index'))
        ->post(route('balance-checks.store'), [
            'actual_balance' => 1_000_000,
        ])
        ->assertSessionHasErrors('period');

    $this->actingAs($otherUser)
        ->get(route('balance-checks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('balance-checks/Index', shouldExist: false)
            ->where('activePeriod', null)
            ->where('expectedBalance', null)
            ->has('checks', 0),
        );
});
