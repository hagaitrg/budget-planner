<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Models\AllocationTemplate;

class UpdateAllocationTemplateRequest extends StoreAllocationTemplateRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof AllocationTemplate
            && ($this->user()?->can('update', $template) ?? false);
    }
}
