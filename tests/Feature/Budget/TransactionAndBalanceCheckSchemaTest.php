<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\BalanceCheck;
use App\Models\Category;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('accepts valid expense, income, and negative or positive adjustments', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->create();
    $allocation = Allocation::factory()->forPeriod($period)->create();
    $category = Category::factory()->create([
        'user_id' => $user->id,
        'template_id' => $allocation->template_id,
    ]);

    $expense = Transaction::factory()->forAllocation($allocation)->forCategory($category)->create([
        'amount' => 75_000,
    ]);
    $income = Transaction::factory()->forPeriod($period)->income(250_000)->create();
    $negativeAdjustment = Transaction::factory()->forPeriod($period)->adjustment(-30_000)->create();
    $positiveAdjustment = Transaction::factory()->forPeriod($period)->adjustment(15_000)->create();

    expect($expense->allocation_id)->toBe($allocation->id)
        ->and($income->allocation_id)->toBeNull()
        ->and($negativeAdjustment->payment_method)->toBeNull()
        ->and($negativeAdjustment->amount)->toBe(-30_000)
        ->and($positiveAdjustment->amount)->toBe(15_000);
});

test('enforces transaction amount, allocation, and payment method check constraints in postgresql', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->create();
    $allocation = Allocation::factory()->forPeriod($period)->create();

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forAllocation($allocation)->create(['amount' => 0]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->income(0)->create(),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->adjustment(0)->create(),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forAllocation($allocation)->create(['payment_method' => null]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->income(100_000)->create(['payment_method' => null]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->create(['allocation_id' => null]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->income(100_000)->create(['allocation_id' => $allocation->id]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forPeriod($period)->adjustment(-10_000)->create(['allocation_id' => $allocation->id]),
    ))->toThrow(QueryException::class);
});

test('enforces unique bill payment per allocation while allowing regular expenses', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->create();
    $bill = Allocation::factory()->forPeriod($period)->bill()->create();

    Transaction::factory()->forAllocation($bill)->billPayment()->create(['amount' => 200_000]);
    Transaction::factory()->forAllocation($bill)->create(['amount' => 15_000, 'is_bill_payment' => false]);

    expect(fn () => DB::transaction(
        fn () => Transaction::factory()->forAllocation($bill)->billPayment()->create(['amount' => 200_000]),
    ))->toThrow(UniqueConstraintViolationException::class);

    expect($bill->transactions()->count())->toBe(2);
});

test('rejects cross-user references on transactions and balance checks via composite foreign keys', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerPeriod = Period::factory()->for($owner)->create();
    $ownerAllocation = Allocation::factory()->forPeriod($ownerPeriod)->create();
    $ownerCategory = Category::factory()->create([
        'user_id' => $owner->id,
        'template_id' => $ownerAllocation->template_id,
    ]);

    $intruderPeriod = Period::factory()->for($intruder)->create();
    $intruderAllocation = Allocation::factory()->forPeriod($intruderPeriod)->create();

    expect(fn () => DB::transaction(
        fn () => DB::table('transactions')->insert([
            'user_id' => $intruder->id,
            'period_id' => $ownerPeriod->id,
            'allocation_id' => $intruderAllocation->id,
            'category_id' => null,
            'type' => TransactionType::Expense->value,
            'amount' => 10_000,
            'payment_method' => PaymentMethod::Qris->value,
            'occurred_on' => '2026-12-10',
            'is_bill_payment' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => DB::table('transactions')->insert([
            'user_id' => $intruder->id,
            'period_id' => $intruderPeriod->id,
            'allocation_id' => $ownerAllocation->id,
            'category_id' => null,
            'type' => TransactionType::Expense->value,
            'amount' => 10_000,
            'payment_method' => PaymentMethod::Qris->value,
            'occurred_on' => '2026-12-10',
            'is_bill_payment' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => DB::table('transactions')->insert([
            'user_id' => $intruder->id,
            'period_id' => $intruderPeriod->id,
            'allocation_id' => $intruderAllocation->id,
            'category_id' => $ownerCategory->id,
            'type' => TransactionType::Expense->value,
            'amount' => 10_000,
            'payment_method' => PaymentMethod::Qris->value,
            'occurred_on' => '2026-12-10',
            'is_bill_payment' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(
        fn () => DB::table('balance_checks')->insert([
            'user_id' => $intruder->id,
            'period_id' => $ownerPeriod->id,
            'actual_balance' => 1_000_000,
            'expected_balance' => 1_000_000,
            'checked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);
});

test('prevents mass assignment of user_id on transaction and balance check', function () {
    $otherUser = User::factory()->create();

    $transaction = new Transaction;
    $transaction->fill([
        'user_id' => $otherUser->id,
        'type' => TransactionType::Expense,
        'amount' => 50_000,
        'payment_method' => PaymentMethod::Qris,
        'occurred_on' => '2026-12-10',
    ]);

    $balanceCheck = new BalanceCheck;
    $balanceCheck->fill([
        'user_id' => $otherUser->id,
        'actual_balance' => 1_000_000,
        'expected_balance' => 1_000_000,
        'checked_at' => now(),
    ]);

    expect(isset($transaction->getAttributes()['user_id']))->toBeFalse()
        ->and(isset($balanceCheck->getAttributes()['user_id']))->toBeFalse();
});

test('policies isolate transactions and balance checks per user and protect closed periods', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $activePeriod = Period::factory()->for($owner)->active()->create(['start_date' => '2026-12-01']);
    $closedPeriod = Period::factory()->for($owner)->closed('2026-11-30')->create(['start_date' => '2026-11-01']);

    $activeAllocation = Allocation::factory()->forPeriod($activePeriod)->create();
    $closedAllocation = Allocation::factory()->forPeriod($closedPeriod)->create();

    $activeTransaction = Transaction::factory()->forAllocation($activeAllocation)->create();
    $closedTransaction = Transaction::factory()->forAllocation($closedAllocation)->create();
    $balanceCheck = BalanceCheck::factory()->forPeriod($activePeriod)->create();

    expect($owner->can('view', $activeTransaction))->toBeTrue()
        ->and($owner->can('update', $activeTransaction))->toBeTrue()
        ->and($owner->can('delete', $activeTransaction))->toBeTrue()
        ->and($owner->can('update', $closedTransaction))->toBeFalse()
        ->and($owner->can('delete', $closedTransaction))->toBeFalse()
        ->and($otherUser->can('view', $activeTransaction))->toBeFalse()
        ->and($otherUser->can('update', $activeTransaction))->toBeFalse()
        ->and($otherUser->can('delete', $activeTransaction))->toBeFalse();

    expect($owner->can('view', $balanceCheck))->toBeTrue()
        ->and($owner->can('update', $balanceCheck))->toBeFalse()
        ->and($owner->can('delete', $balanceCheck))->toBeFalse()
        ->and($otherUser->can('view', $balanceCheck))->toBeFalse();
});

test('deleting a user cascades cleanly across all budget tables in postgresql', function () {
    $user = User::factory()->create();
    $period = Period::factory()->for($user)->create();
    $allocation = Allocation::factory()->forPeriod($period)->create();
    $category = Category::factory()->create([
        'user_id' => $user->id,
        'template_id' => $allocation->template_id,
    ]);
    Transaction::factory()->forAllocation($allocation)->forCategory($category)->create();
    BalanceCheck::factory()->forPeriod($period)->create();

    $user->delete();

    expect(DB::table('allocation_templates')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('categories')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('periods')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('allocations')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('transactions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('balance_checks')->where('user_id', $user->id)->count())->toBe(0);
});
