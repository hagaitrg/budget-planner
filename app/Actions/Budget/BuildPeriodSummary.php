<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\Allocation;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Budget\BalanceReconciler;
use App\Support\Budget\BudgetSummaryCalculator;

/**
 * @phpstan-import-type AllocationSummary from BudgetSummaryCalculator
 * @phpstan-import-type PeriodTotals from BudgetSummaryCalculator
 * @phpstan-import-type CategorySummary from BudgetSummaryCalculator
 * @phpstan-import-type TransactionInput from BudgetSummaryCalculator
 * @phpstan-import-type PeriodComparison from BudgetSummaryCalculator
 */
final class BuildPeriodSummary
{
    public function __construct(
        private BudgetSummaryCalculator $summaryCalculator,
        private BalanceReconciler $balanceReconciler,
    ) {}

    /**
     * @return array{
     *     summary: array{
     *         allocations: list<AllocationSummary>,
     *         totals: PeriodTotals,
     *         categories: list<CategorySummary>,
     *         top_expenses: list<TransactionInput>,
     *         comparison: PeriodComparison,
     *     },
     *     expected_balance: int,
     * }
     */
    public function handle(User $user, Period $period): array
    {
        $allocations = $period->allocations()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $transactions = $period->transactions()
            ->with('category:id,name')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get();

        $previousPeriod = $user->periods()
            ->whereKeyNot($period->id)
            ->where(static function ($query) use ($period): void {
                $startDate = $period->start_date->toDateString();

                $query->where('start_date', '<', $startDate)
                    ->orWhere(static function ($nested) use ($startDate, $period): void {
                        $nested->where('start_date', $startDate)
                            ->where('id', '<', $period->id);
                    });
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();

        $previousTransactions = $previousPeriod !== null
            ? array_values($previousPeriod->transactions()
                ->with('category:id,name')
                ->get()
                ->map(fn (Transaction $transaction): array => $this->mapTransaction($transaction))
                ->all())
            : null;

        $allocationInputs = array_values($allocations
            ->map(static fn (Allocation $allocation): array => [
                'id' => $allocation->id,
                'name' => $allocation->name,
                'planned_amount' => $allocation->planned_amount,
                'is_bill' => $allocation->is_bill,
            ])
            ->all());

        $transactionInputs = array_values($transactions
            ->map(fn (Transaction $transaction): array => $this->mapTransaction($transaction))
            ->all());

        $summary = $this->summaryCalculator->summarizePeriod(
            allocations: $allocationInputs,
            transactions: $transactionInputs,
            previousTransactions: $previousTransactions,
        );

        $expectedBalance = $this->balanceReconciler->expectedBalance(
            openingBalance: $period->opening_balance,
            salary: $period->salary,
            totalIncome: $summary['totals']['total_income'],
            totalAdjustment: $summary['totals']['total_adjustment'],
            totalExpense: $summary['totals']['total_expense'],
        );

        return [
            'summary' => $summary,
            'expected_balance' => $expectedBalance,
        ];
    }

    /**
     * @return TransactionInput
     */
    private function mapTransaction(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'allocation_id' => $transaction->allocation_id,
            'category_id' => $transaction->category_id,
            'category_name' => $transaction->category?->name,
            'note' => $transaction->note,
            'occurred_on' => $transaction->occurred_on->toDateString(),
            'is_bill_payment' => $transaction->is_bill_payment,
        ];
    }
}
