<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\User;
use App\Support\Budget\DefaultTemplateCatalog;
use Illuminate\Support\Facades\DB;

final class SeedDefaultTemplatesForUser
{
    public function handle(User $user): int
    {
        return DB::transaction(static function () use ($user): int {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($user->allocationTemplates()->exists()) {
                return 0;
            }

            $created = 0;

            foreach (DefaultTemplateCatalog::all() as $item) {
                $user->allocationTemplates()->create($item);
                $created++;
            }

            return $created;
        });
    }
}
