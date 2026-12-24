<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckBudgetIntegrityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'budget:check-integrity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify read-only database invariants across budget tables';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $multipleActivePeriods = DB::query()
            ->fromSub(
                DB::table('periods')
                    ->select('user_id')
                    ->whereNull('end_date')
                    ->groupBy('user_id')
                    ->havingRaw('COUNT(*) > 1'),
                'multiple_active_periods',
            )
            ->count();

        $multipleActiveRemainders = DB::query()
            ->fromSub(
                DB::table('allocation_templates')
                    ->select('user_id')
                    ->where('type', 'remainder')
                    ->where('is_active', true)
                    ->groupBy('user_id')
                    ->havingRaw('COUNT(*) > 1'),
                'multiple_active_remainders',
            )
            ->count();

        $duplicateBillPayments = DB::query()
            ->fromSub(
                DB::table('transactions')
                    ->select('allocation_id')
                    ->where('is_bill_payment', true)
                    ->groupBy('allocation_id')
                    ->havingRaw('COUNT(*) > 1'),
                'duplicate_bill_payments',
            )
            ->count();

        $crossPeriodAllocations = DB::table('transactions')
            ->join('allocations', 'transactions.allocation_id', '=', 'allocations.id')
            ->whereColumn('transactions.period_id', '<>', 'allocations.period_id')
            ->count();

        $invalidAllocationLinks = DB::table('transactions')
            ->where(static function ($query): void {
                $query->where(static function ($expense): void {
                    $expense->where('type', 'expense')
                        ->whereNull('allocation_id');
                })->orWhere(static function ($nonExpense): void {
                    $nonExpense->whereIn('type', ['income', 'adjustment'])
                        ->whereNotNull('allocation_id');
                });
            })
            ->count();

        $rows = [
            ['User dengan >1 periode aktif', $multipleActivePeriods],
            ['User dengan >1 template remainder aktif', $multipleActiveRemainders],
            ['Pembayaran tagihan ganda per pos', $duplicateBillPayments],
            ['Transaksi merujuk pos dari periode lain', $crossPeriodAllocations],
            ['Relasi allocation_id tidak sesuai tipe transaksi', $invalidAllocationLinks],
        ];

        $this->table(['Pemeriksaan', 'Pelanggaran'], $rows);

        $totalViolations = $multipleActivePeriods
            + $multipleActiveRemainders
            + $duplicateBillPayments
            + $crossPeriodAllocations
            + $invalidAllocationLinks;

        if ($totalViolations > 0) {
            $this->components->error('Ditemukan pelanggaran integritas data.');

            return self::FAILURE;
        }

        $this->components->info('Seluruh pemeriksaan integritas data lolos (0 pelanggaran).');

        return self::SUCCESS;
    }
}
