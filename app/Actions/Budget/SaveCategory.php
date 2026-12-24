<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\Category;
use App\Models\User;

final class SaveCategory
{
    /**
     * @param  array{
     *     template_id: int,
     *     name: string,
     * }  $data
     */
    public function handle(User $user, array $data, ?Category $category = null): Category
    {
        $attributes = [
            'template_id' => $data['template_id'],
            'name' => $data['name'],
        ];

        if ($category !== null) {
            $category->update($attributes);

            return $category->refresh();
        }

        return $user->categories()->create([
            ...$attributes,
            'is_active' => true,
        ]);
    }
}
