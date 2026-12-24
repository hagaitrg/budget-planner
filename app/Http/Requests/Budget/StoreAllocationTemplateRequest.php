<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Enums\AllocationType;
use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAllocationTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $valueRules = match ($this->input('type')) {
            AllocationType::Fixed->value => ['required', 'integer', 'min:0', 'max:'.SalarySplitCalculator::MAX_SALARY],
            AllocationType::Percent->value => ['required', 'integer', 'min:0', 'max:'.SalarySplitCalculator::BASIS_POINTS_SCALE],
            AllocationType::Remainder->value => ['nullable', 'integer', 'in:0'],
            default => ['nullable', 'integer'],
        };

        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AllocationType::class)],
            'value' => $valueRules,
            'is_bill' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     type: AllocationType,
     *     value: int|null,
     *     is_bill?: bool,
     *     sort_order?: int,
     * }
     */
    public function payload(): array
    {
        $payload = [
            'name' => $this->string('name')->toString(),
            'type' => $this->enum('type', AllocationType::class) ?? AllocationType::Fixed,
            'value' => $this->filled('value') ? $this->integer('value') : null,
        ];

        if ($this->has('is_bill')) {
            $payload['is_bill'] = $this->boolean('is_bill');
        }

        if ($this->has('sort_order')) {
            $payload['sort_order'] = $this->integer('sort_order');
        }

        return $payload;
    }
}
