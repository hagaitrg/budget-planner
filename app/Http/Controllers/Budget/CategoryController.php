<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\DeactivateCategory;
use App\Actions\Budget\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreCategoryRequest;
use App\Http\Requests\Budget\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, SaveCategory $action): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $action->handle($request->user(), $request->payload());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil ditambahkan.',
        ]);

        return to_route('templates.index');
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        SaveCategory $action,
    ): RedirectResponse {
        Gate::authorize('update', $category);

        $action->handle($request->user(), $request->payload(), $category);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil diperbarui.',
        ]);

        return to_route('templates.index');
    }

    public function deactivate(Category $category, DeactivateCategory $action): RedirectResponse
    {
        Gate::authorize('deactivate', $category);

        $action->handle($category);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori dinonaktifkan.',
        ]);

        return to_route('templates.index');
    }
}
