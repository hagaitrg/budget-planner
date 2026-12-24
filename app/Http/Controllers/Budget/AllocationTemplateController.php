<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\DeactivateAllocationTemplate;
use App\Actions\Budget\SaveAllocationTemplate;
use App\Actions\Budget\SeedDefaultTemplatesForUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreAllocationTemplateRequest;
use App\Http\Requests\Budget\UpdateAllocationTemplateRequest;
use App\Models\AllocationTemplate;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AllocationTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        $templates = $request->user()
            ->allocationTemplates()
            ->with(['categories' => static fn ($query) => $query->orderBy('name')->orderBy('id')])
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (AllocationTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'type' => $template->type->value,
                'value' => $template->value,
                'is_bill' => $template->is_bill,
                'is_active' => $template->is_active,
                'sort_order' => $template->sort_order,
                'categories' => $template->categories
                    ->map(static fn (Category $category): array => [
                        'id' => $category->id,
                        'template_id' => $category->template_id,
                        'name' => $category->name,
                        'is_active' => $category->is_active,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('templates/Index', [
            'templates' => $templates,
        ]);
    }

    public function seedDefaults(Request $request, SeedDefaultTemplatesForUser $action): RedirectResponse
    {
        Gate::authorize('create', AllocationTemplate::class);

        $created = $action->handle($request->user());

        Inertia::flash('toast', [
            'type' => $created > 0 ? 'success' : 'info',
            'message' => $created > 0
                ? 'Template default berhasil ditambahkan.'
                : 'Template sudah tersedia.',
        ]);

        return to_route('templates.index');
    }

    public function store(StoreAllocationTemplateRequest $request, SaveAllocationTemplate $action): RedirectResponse
    {
        Gate::authorize('create', AllocationTemplate::class);

        $action->handle($request->user(), $request->payload());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pos template berhasil ditambahkan.',
        ]);

        return to_route('templates.index');
    }

    public function update(
        UpdateAllocationTemplateRequest $request,
        AllocationTemplate $template,
        SaveAllocationTemplate $action,
    ): RedirectResponse {
        Gate::authorize('update', $template);

        $action->handle($request->user(), $request->payload(), $template);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pos template berhasil diperbarui.',
        ]);

        return to_route('templates.index');
    }

    public function deactivate(AllocationTemplate $template, DeactivateAllocationTemplate $action): RedirectResponse
    {
        Gate::authorize('deactivate', $template);

        $action->handle($template);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pos template dinonaktifkan.',
        ]);

        return to_route('templates.index');
    }
}
