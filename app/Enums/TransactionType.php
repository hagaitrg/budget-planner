<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case Expense = 'expense';
    case Income = 'income';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Expense => 'Pengeluaran',
            self::Income => 'Pemasukan',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
