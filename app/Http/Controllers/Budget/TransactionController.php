<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\DeleteTransaction;
use App\Actions\Budget\RecordTransaction;
use App\Actions\Budget\UpdateTransaction;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreTransactionRequest;
use App\Http\Requests\Budget\UpdateTransactionRequest;
use App\Models\Allocation;
use App\Models\Category;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $activePeriod = $user->activePeriod()->first();

        $lastPaymentMethodRaw = $user->transactions()
            ->whereNotNull('payment_method')
            ->latest('occurred_on')
            ->latest('id')
            ->value('payment_method');

        $lastPaymentMethod = $lastPaymentMethodRaw instanceof PaymentMethod
            ? $lastPaymentMethodRaw->value
            : (is_string($lastPaymentMethodRaw) ? $lastPaymentMethodRaw : PaymentMethod::Qris->value);

        if ($activePeriod === null) {
            return Inertia::render('transactions/Index', [
                'activePeriod' => null,
                'transactions' => [],
                'allocations' => [],
                'categories' => [],
                'lastPaymentMethod' => $lastPaymentMethod,
                'defaultDate' => CarbonImmutable::now($user->timezone)->toDateString(),
                'filters' => [
                    'type' => null,
                    'allocation_id' => null,
                    'category_id' => null,
                ],
            ]);
        }

        $typeFilter = $request->enum('type', TransactionType::class);
        $allocationFilter = $request->filled('allocation_id') ? $request->integer('allocation_id') : null;
        $categoryFilter = $request->filled('category_id') ? $request->integer('category_id') : null;

        $allocations = $activePeriod->allocations()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $templateIds = $allocations->pluck('template_id')->all();

        $categories = $user->categories()
            ->active()
            ->whereIn('template_id', $templateIds)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $transactions = $activePeriod->transactions()
            ->with(['allocation:id,name', 'category:id,name'])
            ->when($typeFilter !== null, static fn ($query) => $query->where('type', $typeFilter))
            ->when($allocationFilter !== null, static fn ($query) => $query->where('allocation_id', $allocationFilter))
            ->when($categoryFilter !== null, static fn ($query) => $query->where('category_id', $categoryFilter))
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'type' => $transaction->type->value,
                'amount' => $transaction->amount,
                'allocation_id' => $transaction->allocation_id,
                'allocation_name' => $transaction->allocation?->name,
                'category_id' => $transaction->category_id,
                'category_name' => $transaction->category?->name,
                'payment_method' => $transaction->payment_method?->value,
                'occurred_on' => $transaction->occurred_on->toDateString(),
                'note' => $transaction->note,
                'is_bill_payment' => $transaction->is_bill_payment,
            ])
            ->values()
            ->all();

        return Inertia::render('transactions/Index', [
            'activePeriod' => [
                'id' => $activePeriod->id,
                'start_date' => $activePeriod->start_date->toDateString(),
                'salary' => $activePeriod->salary,
            ],
            'transactions' => $transactions,
            'allocations' => $allocations
                ->map(static fn (Allocation $allocation): array => [
                    'id' => $allocation->id,
                    'template_id' => $allocation->template_id,
                    'name' => $allocation->name,
                    'planned_amount' => $allocation->planned_amount,
                    'is_bill' => $allocation->is_bill,
                ])
                ->values()
                ->all(),
            'categories' => $categories
                ->map(static fn (Category $category): array => [
                    'id' => $category->id,
                    'template_id' => $category->template_id,
                    'name' => $category->name,
                ])
                ->values()
                ->all(),
            'lastPaymentMethod' => $lastPaymentMethod,
            'defaultDate' => CarbonImmutable::now($user->timezone)->toDateString(),
            'filters' => [
                'type' => $typeFilter?->value,
                'allocation_id' => $allocationFilter,
                'category_id' => $categoryFilter,
            ],
        ]);
    }

    public function store(StoreTransactionRequest $request, RecordTransaction $action): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $result = $action->handle($request->user(), $request->payload());

        if ($result['is_overbudget'] && $result['remaining_amount'] !== null) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Transaksi tersimpan, tetapi jatah pos menjadi minus Rp'.number_format(abs($result['remaining_amount']), 0, ',', '.').'.',
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Transaksi berhasil dicatat.',
            ]);
        }

        return back();
    }

    public function update(
        UpdateTransactionRequest $request,
        Transaction $transaction,
        UpdateTransaction $action,
    ): RedirectResponse {
        Gate::authorize('update', $transaction);

        $result = $action->handle($request->user(), $transaction, $request->payload());

        if ($result['is_overbudget'] && $result['remaining_amount'] !== null) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Transaksi diperbarui, tetapi jatah pos menjadi minus Rp'.number_format(abs($result['remaining_amount']), 0, ',', '.').'.',
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Transaksi berhasil diperbarui.',
            ]);
        }

        return to_route('transactions.index');
    }

    public function destroy(Transaction $transaction, DeleteTransaction $action): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $action->handle($transaction);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Transaksi berhasil dihapus.',
        ]);

        return to_route('transactions.index');
    }
}
