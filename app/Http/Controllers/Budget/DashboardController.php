<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\BuildPeriodSummary;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Models\Category;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function show(Request $request, BuildPeriodSummary $summaryBuilder): Response
    {
        $user = $request->user();
        $hasTemplates = $user->allocationTemplates()->active()->exists();
        $activePeriod = $user->activePeriod()->first();

        if ($activePeriod === null) {
            return Inertia::render('Dashboard', [
                'hasTemplates' => $hasTemplates,
                'activePeriod' => null,
                'summary' => null,
                'expectedBalance' => null,
                'bills' => [],
                'quickAdd' => null,
            ]);
        }

        $built = $summaryBuilder->handle($user, $activePeriod);

        $bills = array_values(array_filter(
            $built['summary']['allocations'],
            static fn (array $allocation): bool => $allocation['is_bill'],
        ));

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

        $lastPaymentMethodRaw = $user->transactions()
            ->whereNotNull('payment_method')
            ->latest('occurred_on')
            ->latest('id')
            ->value('payment_method');

        $lastPaymentMethod = $lastPaymentMethodRaw instanceof PaymentMethod
            ? $lastPaymentMethodRaw->value
            : (is_string($lastPaymentMethodRaw) ? $lastPaymentMethodRaw : PaymentMethod::Qris->value);

        return Inertia::render('Dashboard', [
            'hasTemplates' => $hasTemplates,
            'activePeriod' => [
                'id' => $activePeriod->id,
                'start_date' => $activePeriod->start_date->toDateString(),
                'salary' => $activePeriod->salary,
                'opening_balance' => $activePeriod->opening_balance,
            ],
            'summary' => $this->serializeSummary($built['summary']),
            'expectedBalance' => $built['expected_balance'],
            'bills' => $bills,
            'quickAdd' => [
                'allocations' => $allocations
                    ->map(static fn (Allocation $allocation): array => [
                        'id' => $allocation->id,
                        'template_id' => $allocation->template_id,
                        'name' => $allocation->name,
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
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function serializeSummary(array $summary): array
    {
        $topExpenses = array_map(
            static fn (array $transaction): array => [
                ...$transaction,
                'type' => $transaction['type']->value,
            ],
            $summary['top_expenses'],
        );

        return [
            ...$summary,
            'top_expenses' => $topExpenses,
        ];
    }
}
