<?php

declare(strict_types=1);

use App\Enums\TransactionType;
use App\Support\Budget\BudgetSummaryCalculator;

/**
 * @param  array{
 *     id: int,
 *     type?: TransactionType,
 *     amount: int,
 *     allocation_id?: int|null,
 *     category_id?: int|null,
 *     category_name?: string|null,
 *     note?: string|null,
 *     occurred_on?: string,
 *     is_bill_payment?: bool,
 * }  $overrides
 * @return array{
 *     id: int,
 *     type: TransactionType,
 *     amount: int,
 *     allocation_id: int|null,
 *     category_id: int|null,
 *     category_name: string|null,
 *     note: string|null,
 *     occurred_on: string,
 *     is_bill_payment: bool,
 * }
 */
function makeTransactionInput(array $overrides): array
{
    return [
        'id' => $overrides['id'],
        'type' => $overrides['type'] ?? TransactionType::Expense,
        'amount' => $overrides['amount'],
        'allocation_id' => $overrides['allocation_id'] ?? 1,
        'category_id' => $overrides['category_id'] ?? null,
        'category_name' => $overrides['category_name'] ?? null,
        'note' => $overrides['note'] ?? null,
        'occurred_on' => $overrides['occurred_on'] ?? '2026-12-10',
        'is_bill_payment' => $overrides['is_bill_payment'] ?? false,
    ];
}

test('summarizes allocations with remaining, overbudget, usage basis points, and bill status', function () {
    $calculator = new BudgetSummaryCalculator;

    $allocations = [
        ['id' => 1, 'name' => 'Listrik', 'planned_amount' => 200_000, 'is_bill' => true],
        ['id' => 2, 'name' => 'Kebutuhan Bulanan', 'planned_amount' => 1_000_000, 'is_bill' => false],
        ['id' => 3, 'name' => 'Cadangan Nol', 'planned_amount' => 0, 'is_bill' => false],
        ['id' => 4, 'name' => 'Internet', 'planned_amount' => 200_000, 'is_bill' => true],
    ];

    $transactions = [
        makeTransactionInput(['id' => 1, 'allocation_id' => 1, 'amount' => 215_000, 'is_bill_payment' => true]),
        makeTransactionInput(['id' => 2, 'allocation_id' => 2, 'amount' => 300_000]),
        makeTransactionInput(['id' => 3, 'allocation_id' => 2, 'amount' => 200_000]),
        makeTransactionInput(['id' => 4, 'allocation_id' => 3, 'amount' => 50_000]),
        makeTransactionInput(['id' => 5, 'type' => TransactionType::Income, 'allocation_id' => null, 'amount' => 500_000]),
    ];

    $summaries = $calculator->summarizeAllocations($allocations, $transactions);

    expect($summaries)->toBe([
        [
            'id' => 1,
            'name' => 'Listrik',
            'planned_amount' => 200_000,
            'spent_amount' => 215_000,
            'remaining_amount' => -15_000,
            'is_overbudget' => true,
            'overbudget_amount' => 15_000,
            'usage_basis_points' => 10_750,
            'is_bill' => true,
            'is_bill_paid' => true,
        ],
        [
            'id' => 2,
            'name' => 'Kebutuhan Bulanan',
            'planned_amount' => 1_000_000,
            'spent_amount' => 500_000,
            'remaining_amount' => 500_000,
            'is_overbudget' => false,
            'overbudget_amount' => 0,
            'usage_basis_points' => 5_000,
            'is_bill' => false,
            'is_bill_paid' => false,
        ],
        [
            'id' => 3,
            'name' => 'Cadangan Nol',
            'planned_amount' => 0,
            'spent_amount' => 50_000,
            'remaining_amount' => -50_000,
            'is_overbudget' => true,
            'overbudget_amount' => 50_000,
            'usage_basis_points' => 10_000,
            'is_bill' => false,
            'is_bill_paid' => false,
        ],
        [
            'id' => 4,
            'name' => 'Internet',
            'planned_amount' => 200_000,
            'spent_amount' => 0,
            'remaining_amount' => 200_000,
            'is_overbudget' => false,
            'overbudget_amount' => 0,
            'usage_basis_points' => 0,
            'is_bill' => true,
            'is_bill_paid' => false,
        ],
    ]);
});

test('summarizes expenses by category including uncategorized with deterministic sort', function () {
    $calculator = new BudgetSummaryCalculator;

    $transactions = [
        makeTransactionInput(['id' => 1, 'amount' => 50_000, 'category_id' => 2, 'category_name' => 'Transport']),
        makeTransactionInput(['id' => 2, 'amount' => 150_000, 'category_id' => 1, 'category_name' => 'Makan']),
        makeTransactionInput(['id' => 3, 'amount' => 100_000, 'category_id' => 3, 'category_name' => 'Kopi']),
        makeTransactionInput(['id' => 4, 'amount' => 100_000, 'category_id' => 4, 'category_name' => 'Bensin']),
        makeTransactionInput(['id' => 5, 'amount' => 75_000, 'category_id' => null, 'category_name' => null]),
        makeTransactionInput(['id' => 6, 'type' => TransactionType::Adjustment, 'allocation_id' => null, 'amount' => -20_000]),
    ];

    $categories = $calculator->summarizeByCategory($transactions);

    expect($categories)->toBe([
        ['category_id' => 1, 'category_name' => 'Makan', 'total_amount' => 150_000, 'transaction_count' => 1],
        ['category_id' => 4, 'category_name' => 'Bensin', 'total_amount' => 100_000, 'transaction_count' => 1],
        ['category_id' => 3, 'category_name' => 'Kopi', 'total_amount' => 100_000, 'transaction_count' => 1],
        ['category_id' => null, 'category_name' => 'Tanpa kategori', 'total_amount' => 75_000, 'transaction_count' => 1],
        ['category_id' => 2, 'category_name' => 'Transport', 'total_amount' => 50_000, 'transaction_count' => 1],
    ]);
});

test('returns top 5 expenses ignoring non-expense entries with deterministic tie-breakers', function () {
    $calculator = new BudgetSummaryCalculator;

    $transactions = [
        makeTransactionInput(['id' => 1, 'amount' => 100_000, 'occurred_on' => '2026-12-01']),
        makeTransactionInput(['id' => 2, 'amount' => 250_000, 'occurred_on' => '2026-12-05']),
        makeTransactionInput(['id' => 3, 'amount' => 250_000, 'occurred_on' => '2026-12-06']),
        makeTransactionInput(['id' => 4, 'amount' => 250_000, 'occurred_on' => '2026-12-06']),
        makeTransactionInput(['id' => 5, 'amount' => 500_000, 'occurred_on' => '2026-12-02']),
        makeTransactionInput(['id' => 6, 'amount' => 180_000, 'occurred_on' => '2026-12-03']),
        makeTransactionInput(['id' => 7, 'type' => TransactionType::Income, 'allocation_id' => null, 'amount' => 9_000_000]),
        makeTransactionInput(['id' => 8, 'type' => TransactionType::Adjustment, 'allocation_id' => null, 'amount' => 700_000]),
    ];

    $top = $calculator->topExpenses($transactions);

    expect(array_column($top, 'id'))->toBe([5, 4, 3, 2, 6]);

    expect(fn () => $calculator->topExpenses($transactions, 0))
        ->toThrow(InvalidArgumentException::class);
});

test('calculates net unknown adjustments across positive and negative entries', function () {
    $calculator = new BudgetSummaryCalculator;

    $transactions = [
        makeTransactionInput(['id' => 1, 'type' => TransactionType::Adjustment, 'allocation_id' => null, 'amount' => -80_000]),
        makeTransactionInput(['id' => 2, 'type' => TransactionType::Adjustment, 'allocation_id' => null, 'amount' => 30_000]),
        makeTransactionInput(['id' => 3, 'type' => TransactionType::Expense, 'amount' => 50_000]),
    ];

    expect($calculator->totalUnknownAdjustments($transactions))->toBe(-50_000);
});

test('compares current period with previous period including category unions and zero baseline', function () {
    $calculator = new BudgetSummaryCalculator;

    $current = [
        makeTransactionInput(['id' => 1, 'amount' => 300_000, 'category_id' => 1, 'category_name' => 'Makan']),
        makeTransactionInput(['id' => 2, 'amount' => 100_000, 'category_id' => 2, 'category_name' => 'Kopi']),
    ];

    expect($calculator->compareWithPreviousPeriod($current, null))->toBe([
        'has_previous' => false,
        'previous_total_expense' => null,
        'expense_delta' => null,
        'expense_delta_basis_points' => null,
        'category_deltas' => [],
    ]);

    $previous = [
        makeTransactionInput(['id' => 10, 'amount' => 200_000, 'category_id' => 1, 'category_name' => 'Makan']),
        makeTransactionInput(['id' => 11, 'amount' => 300_000, 'category_id' => 3, 'category_name' => 'Bensin']),
    ];

    $comparison = $calculator->compareWithPreviousPeriod($current, $previous);

    expect($comparison)->toBe([
        'has_previous' => true,
        'previous_total_expense' => 500_000,
        'expense_delta' => -100_000,
        'expense_delta_basis_points' => -2_000,
        'category_deltas' => [
            ['category_id' => 3, 'category_name' => 'Bensin', 'current_amount' => 0, 'previous_amount' => 300_000, 'delta' => -300_000],
            ['category_id' => 2, 'category_name' => 'Kopi', 'current_amount' => 100_000, 'previous_amount' => 0, 'delta' => 100_000],
            ['category_id' => 1, 'category_name' => 'Makan', 'current_amount' => 300_000, 'previous_amount' => 200_000, 'delta' => 100_000],
        ],
    ]);

    $zeroBaseline = $calculator->compareWithPreviousPeriod($current, []);

    expect($zeroBaseline['has_previous'])->toBeTrue()
        ->and($zeroBaseline['previous_total_expense'])->toBe(0)
        ->and($zeroBaseline['expense_delta'])->toBe(400_000)
        ->and($zeroBaseline['expense_delta_basis_points'])->toBeNull();
});

test('builds complete period summary payload', function () {
    $calculator = new BudgetSummaryCalculator;

    $allocations = [
        ['id' => 1, 'name' => 'Kebutuhan Bulanan', 'planned_amount' => 1_000_000, 'is_bill' => false],
    ];

    $transactions = [
        makeTransactionInput(['id' => 1, 'allocation_id' => 1, 'amount' => 400_000, 'category_id' => 1, 'category_name' => 'Makan']),
        makeTransactionInput(['id' => 2, 'type' => TransactionType::Income, 'allocation_id' => null, 'amount' => 150_000]),
        makeTransactionInput(['id' => 3, 'type' => TransactionType::Adjustment, 'allocation_id' => null, 'amount' => -25_000]),
    ];

    $summary = $calculator->summarizePeriod($allocations, $transactions, null);

    expect($summary['totals'])->toBe([
        'total_planned' => 1_000_000,
        'total_expense' => 400_000,
        'total_income' => 150_000,
        'total_adjustment' => -25_000,
        'total_remaining' => 600_000,
    ])
        ->and($summary['allocations'])->toHaveCount(1)
        ->and($summary['categories'])->toHaveCount(1)
        ->and($summary['top_expenses'])->toHaveCount(1)
        ->and($summary['comparison']['has_previous'])->toBeFalse();
});
