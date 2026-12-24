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
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordTransaction
{
    /**
     * @param  array{
     *     type: TransactionType|string,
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
    public function handle(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $period = $user->activePeriod()->lockForUpdate()->first();

            if ($period === null) {
                throw ValidationException::withMessages([
                    'period' => 'Belum ada periode gajian aktif. Mulai periode baru terlebih dahulu.',
                ]);
            }

            $type = $data['type'] instanceof TransactionType
                ? $data['type']
                : TransactionType::from($data['type']);

            $paymentMethod = isset($data['payment_method'])
                ? ($data['payment_method'] instanceof PaymentMethod
                    ? $data['payment_method']
                    : PaymentMethod::from($data['payment_method']))
                : null;

            $occurredOn = isset($data['occurred_on']) && $data['occurred_on'] !== ''
                ? $data['occurred_on']
                : CarbonImmutable::now($user->timezone)->toDateString();

            $note = $data['note'] ?? null;

            if ($type === TransactionType::Expense) {
                [$allocation, $category] = $this->resolveExpenseTarget(
                    $user,
                    $period,
                    $data['allocation_id'] ?? null,
                    $data['category_id'] ?? null,
                );

                $transaction = $user->transactions()->create([
                    'period_id' => $period->id,
                    'allocation_id' => $allocation->id,
                    'category_id' => $category?->id,
                    'type' => TransactionType::Expense,
                    'amount' => $data['amount'],
                    'payment_method' => $paymentMethod,
                    'occurred_on' => $occurredOn,
                    'note' => $note,
                    'is_bill_payment' => false,
                ]);

                $spent = (int) $allocation->transactions()
                    ->where('type', TransactionType::Expense)
                    ->sum('amount');

                $remaining = $allocation->planned_amount - $spent;

                return [
                    'transaction' => $transaction,
                    'remaining_amount' => $remaining,
                    'is_overbudget' => $remaining < 0,
                ];
            }

            $transaction = $user->transactions()->create([
                'period_id' => $period->id,
                'allocation_id' => null,
                'category_id' => null,
                'type' => $type,
                'amount' => $data['amount'],
                'payment_method' => $paymentMethod,
                'occurred_on' => $occurredOn,
                'note' => $note,
                'is_bill_payment' => false,
            ]);

            return [
                'transaction' => $transaction,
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

        $allocation = null;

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
