<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

final class DeleteTransaction
{
    public function handle(Transaction $transaction): void
    {
        if ($transaction->period === null || ! $transaction->period->isActive()) {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi pada periode yang sudah ditutup tidak dapat dihapus.',
            ]);
        }

        $transaction->delete();
    }
}
