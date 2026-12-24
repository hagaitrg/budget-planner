<?php

declare(strict_types=1);

use App\Support\Budget\BalanceReconciler;

test('reconciles exact matching balance as balanced', function () {
    $reconciler = new BalanceReconciler;

    $result = $reconciler->reconcile(
        openingBalance: 500_000,
        salary: 10_000_000,
        totalIncome: 250_000,
        totalAdjustment: -50_000,
        totalExpense: 6_200_000,
        actualBalance: 4_500_000,
    );

    expect($result)->toBe([
        'expected_balance' => 4_500_000,
        'actual_balance' => 4_500_000,
        'difference' => 0,
        'is_balanced' => true,
    ]);
});

test('reports negative difference when actual balance is lower than expected', function () {
    $reconciler = new BalanceReconciler;

    $result = $reconciler->reconcile(
        openingBalance: 100_000,
        salary: 5_000_000,
        totalIncome: 0,
        totalAdjustment: 0,
        totalExpense: 2_100_000,
        actualBalance: 2_925_000,
    );

    expect($result)->toBe([
        'expected_balance' => 3_000_000,
        'actual_balance' => 2_925_000,
        'difference' => -75_000,
        'is_balanced' => false,
    ]);
});

test('reports positive difference when actual balance is higher than expected', function () {
    $reconciler = new BalanceReconciler;

    $result = $reconciler->reconcile(
        openingBalance: 0,
        salary: 5_000_000,
        totalIncome: 0,
        totalAdjustment: 0,
        totalExpense: 2_000_000,
        actualBalance: 3_120_000,
    );

    expect($result)->toBe([
        'expected_balance' => 3_000_000,
        'actual_balance' => 3_120_000,
        'difference' => 120_000,
        'is_balanced' => false,
    ]);
});

test('supports negative opening balance and negative adjustments', function () {
    $reconciler = new BalanceReconciler;

    $expected = $reconciler->expectedBalance(
        openingBalance: -200_000,
        salary: 5_000_000,
        totalIncome: 100_000,
        totalAdjustment: -150_000,
        totalExpense: 1_000_000,
    );

    expect($expected)->toBe(3_750_000);
});

test('rejects negative salary, total income, or total expense', function () {
    $reconciler = new BalanceReconciler;

    expect(fn () => $reconciler->expectedBalance(0, -1, 0, 0, 0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $reconciler->expectedBalance(0, 1_000_000, -1, 0, 0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $reconciler->expectedBalance(0, 1_000_000, 0, 0, -1))
        ->toThrow(InvalidArgumentException::class);
});
