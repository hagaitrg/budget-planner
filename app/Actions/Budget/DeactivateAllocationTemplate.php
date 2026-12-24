<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use Illuminate\Validation\ValidationException;

final class DeactivateAllocationTemplate
{
    public function handle(AllocationTemplate $template): AllocationTemplate
    {
        if ($template->type === AllocationType::Remainder && $template->is_active) {
            throw ValidationException::withMessages([
                'template' => 'Pos bertipe sisa (remainder) tidak dapat dinonaktifkan.',
            ]);
        }

        $template->update(['is_active' => false]);

        return $template->refresh();
    }
}
