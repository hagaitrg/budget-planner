<?php

declare(strict_types=1);

namespace App\Support\Budget;

use App\Enums\TransactionType;
use InvalidArgumentException;

/**
 * @phpstan-type AllocationInput array{
 *     id: int,
 *     name: string,
 *     planned_amount: int,
 *     is_bill: bool,
 * }
 * @phpstan-type TransactionInput array{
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
 * @phpstan-type AllocationSummary array{
 *     id: int,
 *     name: string,
 *     planned_amount: int,
 *     spent_amount: int,
 *     remaining_amount: int,
 *     is_overbudget: bool,
 *     overbudget_amount: int,
 *     usage_basis_points: int,
 *     is_bill: bool,
 *     is_bill_paid: bool,
 * }
 * @phpstan-type CategorySummary array{
 *     category_id: int|null,
 *     category_name: string,
 *     total_amount: int,
 *     transaction_count: int,
 * }
 * @phpstan-type CategoryDelta array{
 *     category_id: int|null,
 *     category_name: string,
 *     current_amount: int,
 *     previous_amount: int,
 *     delta: int,
 * }
 * @phpstan-type PeriodComparison array{
 *     has_previous: bool,
 *     previous_total_expense: int|null,
 *     expense_delta: int|null,
 *     expense_delta_basis_points: int|null,
 *     category_deltas: list<CategoryDelta>,
 * }
 * @phpstan-type PeriodTotals array{
 *     total_planned: int,
 *     total_expense: int,
 *     total_income: int,
 *     total_adjustment: int,
 *     total_remaining: int,
 * }
 */
final class BudgetSummaryCalculator
{
    public const int BASIS_POINTS_SCALE = 10_000;

    public const string UNCATEGORIZED_LABEL = 'Tanpa kategori';

    /**
     * Summarize planned, spent, remaining, and bill payment status per allocation.
     *
     * @param  list<AllocationInput>  $allocations
     * @param  list<TransactionInput>  $transactions
     * @return list<AllocationSummary>
     */
    public function summarizeAllocations(array $allocations, array $transactions): array
    {
        /** @var array<int, int> $spentByAllocation */
        $spentByAllocation = [];

        /** @var array<int, bool> $paidBills */
        $paidBills = [];

        foreach ($transactions as $transaction) {
            if ($transaction['type'] !== TransactionType::Expense || $transaction['allocation_id'] === null) {
                continue;
            }

            $allocationId = $transaction['allocation_id'];
            $spentByAllocation[$allocationId] = ($spentByAllocation[$allocationId] ?? 0) + $transaction['amount'];

            if ($transaction['is_bill_payment']) {
                $paidBills[$allocationId] = true;
            }
        }

        $summaries = [];

        foreach ($allocations as $allocation) {
            $allocationId = $allocation['id'];
            $planned = $allocation['planned_amount'];
            $spent = $spentByAllocation[$allocationId] ?? 0;
            $remaining = $planned - $spent;
            $isOverbudget = $remaining < 0;

            $usageBasisPoints = match (true) {
                $planned > 0 => intdiv($spent * self::BASIS_POINTS_SCALE, $planned),
                $spent > 0 => self::BASIS_POINTS_SCALE,
                default => 0,
            };

            $summaries[] = [
                'id' => $allocationId,
                'name' => $allocation['name'],
                'planned_amount' => $planned,
                'spent_amount' => $spent,
                'remaining_amount' => $remaining,
                'is_overbudget' => $isOverbudget,
                'overbudget_amount' => $isOverbudget ? abs($remaining) : 0,
                'usage_basis_points' => $usageBasisPoints,
                'is_bill' => $allocation['is_bill'],
                'is_bill_paid' => $paidBills[$allocationId] ?? false,
            ];
        }

        return $summaries;
    }

    /**
     * Aggregate expense transactions by category with deterministic sorting.
     *
     * @param  list<TransactionInput>  $transactions
     * @return list<CategorySummary>
     */
    public function summarizeByCategory(array $transactions): array
    {
        /** @var array<string, CategorySummary> $grouped */
        $grouped = [];

        foreach ($transactions as $transaction) {
            if ($transaction['type'] !== TransactionType::Expense) {
                continue;
            }

            $categoryId = $transaction['category_id'];
            $key = $this->categoryKey($categoryId);
            $categoryName = $categoryId === null
                ? self::UNCATEGORIZED_LABEL
                : ($transaction['category_name'] ?? self::UNCATEGORIZED_LABEL);

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'category_id' => $categoryId,
                    'category_name' => $categoryName,
                    'total_amount' => 0,
                    'transaction_count' => 0,
                ];
            }

            $grouped[$key]['total_amount'] += $transaction['amount'];
            $grouped[$key]['transaction_count']++;
        }

        $summaries = array_values($grouped);

        usort($summaries, static function (array $left, array $right): int {
            $amountOrder = $right['total_amount'] <=> $left['total_amount'];

            if ($amountOrder !== 0) {
                return $amountOrder;
            }

            return strcmp($left['category_name'], $right['category_name']);
        });

        return $summaries;
    }

    /**
     * Return the largest expense transactions with deterministic tie-breaking.
     *
     * @param  list<TransactionInput>  $transactions
     * @return list<TransactionInput>
     */
    public function topExpenses(array $transactions, int $limit = 5): array
    {
        if ($limit < 1) {
            throw new InvalidArgumentException('Top expenses limit must be at least 1.');
        }

        $expenses = array_values(array_filter(
            $transactions,
            static fn (array $transaction): bool => $transaction['type'] === TransactionType::Expense,
        ));

        usort($expenses, static function (array $left, array $right): int {
            $amountOrder = $right['amount'] <=> $left['amount'];

            if ($amountOrder !== 0) {
                return $amountOrder;
            }

            $dateOrder = strcmp($right['occurred_on'], $left['occurred_on']);

            if ($dateOrder !== 0) {
                return $dateOrder;
            }

            return $right['id'] <=> $left['id'];
        });

        return array_slice($expenses, 0, $limit);
    }

    /**
     * Sum all adjustment transactions (positive and negative) to get net unknown variance.
     *
     * @param  list<TransactionInput>  $transactions
     */
    public function totalUnknownAdjustments(array $transactions): int
    {
        $total = 0;

        foreach ($transactions as $transaction) {
            if ($transaction['type'] === TransactionType::Adjustment) {
                $total += $transaction['amount'];
            }
        }

        return $total;
    }

    /**
     * Compare current period expenses and categories against an optional previous period.
     *
     * @param  list<TransactionInput>  $currentTransactions
     * @param  list<TransactionInput>|null  $previousTransactions
     * @return PeriodComparison
     */
    public function compareWithPreviousPeriod(array $currentTransactions, ?array $previousTransactions = null): array
    {
        if ($previousTransactions === null) {
            return [
                'has_previous' => false,
                'previous_total_expense' => null,
                'expense_delta' => null,
                'expense_delta_basis_points' => null,
                'category_deltas' => [],
            ];
        }

        $currentExpense = $this->totalByType($currentTransactions, TransactionType::Expense);
        $previousExpense = $this->totalByType($previousTransactions, TransactionType::Expense);
        $expenseDelta = $currentExpense - $previousExpense;
        $expenseDeltaBasisPoints = $previousExpense > 0
            ? intdiv($expenseDelta * self::BASIS_POINTS_SCALE, $previousExpense)
            : null;

        /** @var array<string, CategorySummary> $currentMap */
        $currentMap = [];

        foreach ($this->summarizeByCategory($currentTransactions) as $summary) {
            $currentMap[$this->categoryKey($summary['category_id'])] = $summary;
        }

        /** @var array<string, CategorySummary> $previousMap */
        $previousMap = [];

        foreach ($this->summarizeByCategory($previousTransactions) as $summary) {
            $previousMap[$this->categoryKey($summary['category_id'])] = $summary;
        }

        $allKeys = array_unique([...array_keys($currentMap), ...array_keys($previousMap)]);
        $categoryDeltas = [];

        foreach ($allKeys as $key) {
            $current = $currentMap[$key] ?? null;
            $previous = $previousMap[$key] ?? null;
            $currentAmount = $current['total_amount'] ?? 0;
            $previousAmount = $previous['total_amount'] ?? 0;

            $categoryDeltas[] = [
                'category_id' => $current !== null ? $current['category_id'] : $previous['category_id'],
                'category_name' => $current !== null ? $current['category_name'] : $previous['category_name'],
                'current_amount' => $currentAmount,
                'previous_amount' => $previousAmount,
                'delta' => $currentAmount - $previousAmount,
            ];
        }

        usort($categoryDeltas, static function (array $left, array $right): int {
            $deltaOrder = abs($right['delta']) <=> abs($left['delta']);

            if ($deltaOrder !== 0) {
                return $deltaOrder;
            }

            return strcmp($left['category_name'], $right['category_name']);
        });

        return [
            'has_previous' => true,
            'previous_total_expense' => $previousExpense,
            'expense_delta' => $expenseDelta,
            'expense_delta_basis_points' => $expenseDeltaBasisPoints,
            'category_deltas' => $categoryDeltas,
        ];
    }

    /**
     * Build the full summary payload for a budget period.
     *
     * @param  list<AllocationInput>  $allocations
     * @param  list<TransactionInput>  $transactions
     * @param  list<TransactionInput>|null  $previousTransactions
     * @return array{
     *     allocations: list<AllocationSummary>,
     *     totals: PeriodTotals,
     *     categories: list<CategorySummary>,
     *     top_expenses: list<TransactionInput>,
     *     comparison: PeriodComparison,
     * }
     */
    public function summarizePeriod(
        array $allocations,
        array $transactions,
        ?array $previousTransactions = null,
        int $topLimit = 5,
    ): array {
        $totalPlanned = array_sum(array_column($allocations, 'planned_amount'));
        $totalExpense = $this->totalByType($transactions, TransactionType::Expense);
        $totalIncome = $this->totalByType($transactions, TransactionType::Income);
        $totalAdjustment = $this->totalUnknownAdjustments($transactions);

        return [
            'allocations' => $this->summarizeAllocations($allocations, $transactions),
            'totals' => [
                'total_planned' => $totalPlanned,
                'total_expense' => $totalExpense,
                'total_income' => $totalIncome,
                'total_adjustment' => $totalAdjustment,
                'total_remaining' => $totalPlanned - $totalExpense,
            ],
            'categories' => $this->summarizeByCategory($transactions),
            'top_expenses' => $this->topExpenses($transactions, $topLimit),
            'comparison' => $this->compareWithPreviousPeriod($transactions, $previousTransactions),
        ];
    }

    private function categoryKey(?int $categoryId): string
    {
        return $categoryId === null ? 'null' : 'id:'.$categoryId;
    }

    /**
     * @param  list<TransactionInput>  $transactions
     */
    private function totalByType(array $transactions, TransactionType $type): int
    {
        $total = 0;

        foreach ($transactions as $transaction) {
            if ($transaction['type'] === $type) {
                $total += $transaction['amount'];
            }
        }

        return $total;
    }
}
