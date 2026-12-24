<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\TransactionType;
use App\Models\BalanceCheck;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Budget\BalanceReconciler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordBalanceCheck
{
    public function __construct(
        private BalanceReconciler $reconciler,
    ) {}

    /**
     * @return array{
     *     balance_check: BalanceCheck,
     *     difference: int,
     *     adjustment: Transaction|null,
     * }
     */
    public function handle(
        User $user,
        int $actualBalance,
        bool $createAdjustment = false,
        ?string $note = null,
    ): array {
        return DB::transaction(function () use ($user, $actualBalance, $createAdjustment, $note): array {
            $period = $user->activePeriod()->lockForUpdate()->first();

            if ($period === null) {
                throw ValidationException::withMessages([
                    'period' => 'Belum ada periode gajian aktif. Mulai periode baru terlebih dahulu.',
                ]);
            }

            $totalIncome = (int) $period->transactions()
                ->where('type', TransactionType::Income)
                ->sum('amount');

            $totalAdjustment = (int) $period->transactions()
                ->where('type', TransactionType::Adjustment)
                ->sum('amount');

            $totalExpense = (int) $period->transactions()
                ->where('type', TransactionType::Expense)
                ->sum('amount');

            $reconciliation = $this->reconciler->reconcile(
                openingBalance: $period->opening_balance,
                salary: $period->salary,
                totalIncome: $totalIncome,
                totalAdjustment: $totalAdjustment,
                totalExpense: $totalExpense,
                actualBalance: $actualBalance,
            );

            $balanceCheck = $user->balanceChecks()->create([
                'period_id' => $period->id,
                'actual_balance' => $actualBalance,
                'expected_balance' => $reconciliation['expected_balance'],
                'checked_at' => now(),
            ]);

            $adjustment = null;

            if ($createAdjustment && ! $reconciliation['is_balanced']) {
                $adjustment = $user->transactions()->create([
                    'period_id' => $period->id,
                    'allocation_id' => null,
                    'category_id' => null,
                    'type' => TransactionType::Adjustment,
                    'amount' => $reconciliation['difference'],
                    'payment_method' => null,
                    'occurred_on' => CarbonImmutable::now($user->timezone)->toDateString(),
                    'note' => $note !== null && $note !== '' ? $note : 'Tidak diketahui',
                    'is_bill_payment' => false,
                ]);
            }

            return [
                'balance_check' => $balanceCheck,
                'difference' => $reconciliation['difference'],
                'adjustment' => $adjustment,
            ];
        });
    }
}
