<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBalanceCheckRequest extends FormRequest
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
        return [
            'actual_balance' => ['required', 'integer', 'min:-'.SalarySplitCalculator::MAX_SALARY, 'max:'.SalarySplitCalculator::MAX_SALARY],
            'create_adjustment' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array{actual_balance: int, create_adjustment: bool, note: string|null}
     */
    public function payload(): array
    {
        return [
            'actual_balance' => $this->integer('actual_balance'),
            'create_adjustment' => $this->boolean('create_adjustment'),
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }
}
