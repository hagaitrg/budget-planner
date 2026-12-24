<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\RecordBalanceCheck;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreBalanceCheckRequest;
use App\Models\BalanceCheck;
use App\Support\Budget\BalanceReconciler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BalanceCheckController extends Controller
{
    public function index(Request $request, BalanceReconciler $reconciler): Response
    {
        $user = $request->user();
        $activePeriod = $user->activePeriod()->first();

        if ($activePeriod === null) {
            return Inertia::render('balance-checks/Index', [
                'activePeriod' => null,
                'expectedBalance' => null,
                'checks' => [],
            ]);
        }

        $totalIncome = (int) $activePeriod->transactions()
            ->where('type', TransactionType::Income)
            ->sum('amount');

        $totalAdjustment = (int) $activePeriod->transactions()
            ->where('type', TransactionType::Adjustment)
            ->sum('amount');

        $totalExpense = (int) $activePeriod->transactions()
            ->where('type', TransactionType::Expense)
            ->sum('amount');

        $expectedBalance = $reconciler->expectedBalance(
            openingBalance: $activePeriod->opening_balance,
            salary: $activePeriod->salary,
            totalIncome: $totalIncome,
            totalAdjustment: $totalAdjustment,
            totalExpense: $totalExpense,
        );

        $checks = $activePeriod->balanceChecks()
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (BalanceCheck $check): array => [
                'id' => $check->id,
                'actual_balance' => $check->actual_balance,
                'expected_balance' => $check->expected_balance,
                'difference' => $check->actual_balance - $check->expected_balance,
                'checked_at' => $check->checked_at->toISOString(),
            ])
            ->values()
            ->all();

        return Inertia::render('balance-checks/Index', [
            'activePeriod' => [
                'id' => $activePeriod->id,
                'start_date' => $activePeriod->start_date->toDateString(),
                'salary' => $activePeriod->salary,
            ],
            'expectedBalance' => $expectedBalance,
            'checks' => $checks,
        ]);
    }

    public function store(StoreBalanceCheckRequest $request, RecordBalanceCheck $action): RedirectResponse
    {
        Gate::authorize('create', BalanceCheck::class);

        $payload = $request->payload();

        $result = $action->handle(
            user: $request->user(),
            actualBalance: $payload['actual_balance'],
            createAdjustment: $payload['create_adjustment'],
            note: $payload['note'],
        );

        if ($result['difference'] === 0) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Saldo cocok dengan catatan.',
            ]);
        } elseif ($result['adjustment'] !== null) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Cek saldo disimpan bersama penyesuaian Tidak diketahui.',
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Ada selisih saldo Rp'.number_format(abs($result['difference']), 0, ',', '.').'.',
            ]);
        }

        return to_route('balance-checks.index');
    }
}
