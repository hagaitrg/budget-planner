<?php

declare(strict_types=1);

namespace App\Support\Budget;

use InvalidArgumentException;

final class BalanceReconciler
{
    /**
     * Calculate expected daily balance: opening_balance + salary + income + adjustment - expense.
     */
    public function expectedBalance(
        int $openingBalance,
        int $salary,
        int $totalIncome,
        int $totalAdjustment,
        int $totalExpense,
    ): int {
        if ($salary < 0) {
            throw new InvalidArgumentException('Salary cannot be negative.');
        }

        if ($totalIncome < 0) {
            throw new InvalidArgumentException('Total income cannot be negative.');
        }

        if ($totalExpense < 0) {
            throw new InvalidArgumentException('Total expense cannot be negative.');
        }

        return $openingBalance + $salary + $totalIncome + $totalAdjustment - $totalExpense;
    }

    /**
     * Compare actual daily balance against the expected balance calculated from transactions.
     *
     * @return array{
     *     expected_balance: int,
     *     actual_balance: int,
     *     difference: int,
     *     is_balanced: bool,
     * }
     */
    public function reconcile(
        int $openingBalance,
        int $salary,
        int $totalIncome,
        int $totalAdjustment,
        int $totalExpense,
        int $actualBalance,
    ): array {
        $expectedBalance = $this->expectedBalance(
            openingBalance: $openingBalance,
            salary: $salary,
            totalIncome: $totalIncome,
            totalAdjustment: $totalAdjustment,
            totalExpense: $totalExpense,
        );

        $difference = $actualBalance - $expectedBalance;

        return [
            'expected_balance' => $expectedBalance,
            'actual_balance' => $actualBalance,
            'difference' => $difference,
            'is_balanced' => $difference === 0,
        ];
    }
}
