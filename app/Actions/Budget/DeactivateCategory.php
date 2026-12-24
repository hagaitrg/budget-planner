<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\Category;

final class DeactivateCategory
{
    public function handle(Category $category): Category
    {
        $category->update(['is_active' => false]);

        return $category->refresh();
    }
}
