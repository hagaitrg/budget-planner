<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\Category;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateTransaction
{
    /**
     * @param  array{
     *     amount: int,
     *     allocation_id?: int|null,
     *     category_id?: int|null,
     *     payment_method?: PaymentMethod|string|null,
     *     occurred_on?: string|null,
     *     note?: string|null,
     * }  $data
     * @return array{
     *     transaction: Transaction,
     *     remaining_amount: int|null,
     *     is_overbudget: bool,
     * }
     */
    public function handle(User $user, Transaction $transaction, array $data): array
    {
        return DB::transaction(function () use ($user, $transaction, $data): array {
            $period = $transaction->period;

            if ($period === null || ! $period->isActive()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi pada periode yang sudah ditutup tidak dapat diubah.',
                ]);
            }

            $paymentMethod = array_key_exists('payment_method', $data)
                ? ($data['payment_method'] instanceof PaymentMethod
                    ? $data['payment_method']
                    : (is_string($data['payment_method']) ? PaymentMethod::from($data['payment_method']) : null))
                : $transaction->payment_method;

            $occurredOn = isset($data['occurred_on']) && $data['occurred_on'] !== ''
                ? $data['occurred_on']
                : $transaction->occurred_on->toDateString();

            $note = array_key_exists('note', $data) ? $data['note'] : $transaction->note;

            if ($transaction->type === TransactionType::Expense) {
                $targetAllocationId = $transaction->is_bill_payment
                    ? $transaction->allocation_id
                    : (array_key_exists('allocation_id', $data) ? $data['allocation_id'] : $transaction->allocation_id);

                $targetCategoryId = array_key_exists('category_id', $data)
                    ? $data['category_id']
                    : $transaction->category_id;

                [$allocation, $category] = $this->resolveExpenseTarget(
                    $user,
                    $period,
                    $targetAllocationId,
                    $targetCategoryId,
                );

                $transaction->update([
                    'allocation_id' => $allocation->id,
                    'category_id' => $category?->id,
                    'amount' => $data['amount'],
                    'payment_method' => $paymentMethod,
                    'occurred_on' => $occurredOn,
                    'note' => $note,
                ]);

                $spent = (int) $allocation->transactions()
                    ->where('type', TransactionType::Expense)
                    ->sum('amount');

                $remaining = $allocation->planned_amount - $spent;

                return [
                    'transaction' => $transaction->refresh(),
                    'remaining_amount' => $remaining,
                    'is_overbudget' => $remaining < 0,
                ];
            }

            $transaction->update([
                'allocation_id' => null,
                'category_id' => null,
                'amount' => $data['amount'],
                'payment_method' => $paymentMethod,
                'occurred_on' => $occurredOn,
                'note' => $note,
            ]);

            return [
                'transaction' => $transaction->refresh(),
                'remaining_amount' => null,
                'is_overbudget' => false,
            ];
        });
    }

    /**
     * @return array{0: Allocation, 1: Category|null}
     */
    private function resolveExpenseTarget(
        User $user,
        Period $period,
        ?int $allocationId,
        ?int $categoryId,
    ): array {
        $category = null;

        if ($categoryId !== null) {
            $category = $user->categories()->find($categoryId);

            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tidak ditemukan.',
                ]);
            }
        }

        if ($allocationId !== null) {
            $allocation = $period->allocations()
                ->where('user_id', $user->id)
                ->find($allocationId);

            if ($allocation === null) {
                throw ValidationException::withMessages([
                    'allocation_id' => 'Pos alokasi tidak berada pada periode aktif saat ini.',
                ]);
            }
        } elseif ($category !== null) {
            $allocation = $period->allocations()
                ->where('user_id', $user->id)
                ->where('template_id', $category->template_id)
                ->first();

            if ($allocation === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori ini tidak tersedia pada periode aktif saat ini.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'allocation_id' => 'Pilih pos alokasi atau kategori untuk pengeluaran.',
            ]);
        }

        if ($category !== null && $category->template_id !== $allocation->template_id) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori tidak sesuai dengan pos alokasi yang dipilih.',
            ]);
        }

        return [$allocation, $category];
    }
}
