<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\StartNewPeriod;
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
