<?php

declare(strict_types=1);

namespace App\Enums;

enum NotificationType: string
{
    case WeeklyBalanceCheck = 'weekly_balance_check';
    case UnpaidBills = 'unpaid_bills';
    case BudgetThreshold = 'budget_threshold';
    case PeriodSummary = 'period_summary';
    case PaydayReminder = 'payday_reminder';

    public function label(): string
    {
        return match ($this) {
            self::WeeklyBalanceCheck => 'Pengingat Cek Saldo Mingguan',
            self::UnpaidBills => 'Pengingat Tagihan & Tabungan',
            self::BudgetThreshold => 'Peringatan Pos Hampir Habis / Minus',
            self::PeriodSummary => 'Ringkasan Evaluasi Akhir Periode',
            self::PaydayReminder => 'Pengingat Mulai Periode Gajian',
        };
    }
}
