<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use App\Models\Period;
use App\Models\User;
use App\Support\Budget\InsufficientSalaryException;
use App\Support\Budget\SalarySplitCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StartNewPeriod
{
    public function __construct(
        private SalarySplitCalculator $calculator,
    ) {}

    public function handle(
        User $user,
        int $salary,
        int $openingBalance,
        ?string $startDate = null,
    ): Period {
        return DB::transaction(function () use ($user, $salary, $openingBalance, $startDate): Period {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $resolvedStartDate = $startDate !== null
                ? CarbonImmutable::parse($startDate, $user->timezone)->startOfDay()
                : CarbonImmutable::now($user->timezone)->startOfDay();

            $templates = $user->allocationTemplates()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $remainderCount = $templates
                ->filter(static fn (AllocationTemplate $template): bool => $template->type === AllocationType::Remainder)
                ->count();

            if ($remainderCount !== 1) {
                throw ValidationException::withMessages([
                    'templates' => 'Pastikan terdapat tepat satu pos bertipe sisa (remainder) yang aktif sebelum memulai periode.',
                ]);
            }

            $inputs = array_values($templates
                ->map(static fn (AllocationTemplate $template): array => [
                    'template_id' => $template->id,
                    'name' => $template->name,
                    'type' => $template->type,
                    'value' => $template->value,
                    'is_bill' => $template->is_bill,
                    'sort_order' => $template->sort_order,
                ])
                ->all());

            try {
                $split = $this->calculator->calculateOrFail($salary, $inputs);
            } catch (InsufficientSalaryException $exception) {
                throw ValidationException::withMessages([
                    'salary' => 'Gaji kurang Rp'.number_format($exception->shortfall, 0, ',', '.').' untuk menutup seluruh pos alokasi.',
                ]);
            }

            $activePeriod = $user->activePeriod()->lockForUpdate()->first();

            if ($activePeriod !== null) {
                $activeStartDate = $activePeriod->start_date->toDateString();

                if ($resolvedStartDate->toDateString() < $activeStartDate) {
                    throw ValidationException::withMessages([
                        'start_date' => 'Tanggal mulai periode baru tidak boleh lebih awal dari periode aktif saat ini.',
                    ]);
                }

                $endDate = $resolvedStartDate->subDay();

                if ($endDate->toDateString() < $activeStartDate) {
                    $endDate = CarbonImmutable::parse($activeStartDate, $user->timezone)->startOfDay();
                }

                $activePeriod->update([
                    'end_date' => $endDate->toDateString(),
                ]);
            }

            $period = $user->periods()->create([
                'start_date' => $resolvedStartDate->toDateString(),
                'end_date' => null,
                'salary' => $salary,
                'opening_balance' => $openingBalance,
            ]);

            foreach ($split->items as $item) {
                $user->allocations()->create([
                    'period_id' => $period->id,
                    'template_id' => $item['template_id'],
                    'name' => $item['name'],
                    'type' => $item['type'],
                    'value' => $item['value'],
                    'planned_amount' => $item['planned_amount'],
                    'is_bill' => $item['is_bill'],
                    'sort_order' => $item['sort_order'],
                ]);
            }

            return $period;
        });
    }
}
