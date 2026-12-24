<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Qris = 'qris';
    case Ewallet = 'ewallet';
    case Transfer = 'transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Ewallet => 'E-Wallet',
            self::Transfer => 'Transfer',
            self::Cash => 'Tunai',
        };
    }
}
