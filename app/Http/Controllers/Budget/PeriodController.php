<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\BuildPeriodSummary;
use App\Actions\Budget\StartNewPeriod;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StorePeriodRequest;
use App\Models\AllocationTemplate;
use App\Models\Period;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    public function index(Request $request): Response
    {
        $periods = $request->user()
            ->periods()
            ->withSum(
                ['transactions as total_expense' => static fn ($query) => $query->where('type', TransactionType::Expense)],
                'amount',
            )
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Period $period): array => [
                'id' => $period->id,
                'start_date' => $period->start_date->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
                'salary' => $period->salary,
                'opening_balance' => $period->opening_balance,
                'is_active' => $period->isActive(),
                'total_expense' => (int) ($period->getAttribute('total_expense') ?? 0),
            ])
            ->values()
            ->all();

        return Inertia::render('periods/Index', [
            'periods' => $periods,
        ]);
    }

    public function show(Request $request, Period $period, BuildPeriodSummary $summaryBuilder): Response
    {
        Gate::authorize('view', $period);

        $built = $summaryBuilder->handle($request->user(), $period);

        $topExpenses = array_map(
            static fn (array $transaction): array => [
                ...$transaction,
                'type' => $transaction['type']->value,
            ],
            $built['summary']['top_expenses'],
        );

        return Inertia::render('periods/Show', [
            'period' => [
                'id' => $period->id,
                'start_date' => $period->start_date->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
                'salary' => $period->salary,
                'opening_balance' => $period->opening_balance,
                'is_active' => $period->isActive(),
            ],
            'summary' => [
                ...$built['summary'],
                'top_expenses' => $topExpenses,
            ],
            'expectedBalance' => $built['expected_balance'],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        $templates = $user->allocationTemplates()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (AllocationTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'type' => $template->type->value,
                'value' => $template->value,
                'is_bill' => $template->is_bill,
                'sort_order' => $template->sort_order,
            ])
            ->values()
            ->all();

        $activePeriod = $user->activePeriod()->first();

        return Inertia::render('periods/Create', [
            'templates' => $templates,
            'defaultStartDate' => CarbonImmutable::now($user->timezone)->toDateString(),
            'activePeriod' => $activePeriod !== null ? [
                'id' => $activePeriod->id,
                'start_date' => $activePeriod->start_date->toDateString(),
                'salary' => $activePeriod->salary,
            ] : null,
        ]);
    }

    public function store(StorePeriodRequest $request, StartNewPeriod $action): RedirectResponse
    {
        Gate::authorize('create', Period::class);

        $payload = $request->payload();

        $action->handle(
            user: $request->user(),
            salary: $payload['salary'],
            openingBalance: $payload['opening_balance'],
            startDate: $payload['start_date'],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Periode gajian baru berhasil dimulai.',
        ]);

        return to_route('dashboard');
    }
}
