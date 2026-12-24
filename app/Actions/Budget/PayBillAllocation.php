<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Allocation;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PayBillAllocation
{
    public function handle(
        User $user,
        Allocation $allocation,
        ?int $amount = null,
        ?PaymentMethod $paymentMethod = null,
        ?string $occurredOn = null,
        ?string $note = null,
    ): Transaction {
        try {
            return DB::transaction(static function () use ($user, $allocation, $amount, $paymentMethod, $occurredOn, $note): Transaction {
                $lockedAllocation = Allocation::query()
                    ->where('user_id', $user->id)
                    ->whereKey($allocation->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedAllocation === null || ! $lockedAllocation->is_bill) {
                    throw ValidationException::withMessages([
                        'allocation' => 'Pos alokasi ini bukan merupakan tagihan.',
                    ]);
                }

                $period = $lockedAllocation->period;

                if ($period === null || ! $period->isActive()) {
                    throw ValidationException::withMessages([
                        'allocation' => 'Tagihan hanya dapat dibayar pada periode aktif.',
                    ]);
                }

                $alreadyPaid = $lockedAllocation->transactions()
                    ->where('is_bill_payment', true)
                    ->exists();

                if ($alreadyPaid) {
                    throw ValidationException::withMessages([
                        'allocation' => 'Tagihan ini sudah ditandai dibayar pada periode ini.',
                    ]);
                }

                $resolvedAmount = $amount ?? $lockedAllocation->planned_amount;

                if ($resolvedAmount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal pembayaran tagihan harus lebih dari 0.',
                    ]);
                }

                return $user->transactions()->create([
                    'period_id' => $period->id,
                    'allocation_id' => $lockedAllocation->id,
                    'category_id' => null,
                    'type' => TransactionType::Expense,
                    'amount' => $resolvedAmount,
                    'payment_method' => $paymentMethod ?? PaymentMethod::Transfer,
                    'occurred_on' => $occurredOn ?? CarbonImmutable::now($user->timezone)->toDateString(),
                    'note' => $note ?? $lockedAllocation->name,
                    'is_bill_payment' => true,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'allocation' => 'Tagihan ini sudah ditandai dibayar pada periode ini.',
            ]);
        }
    }
}
