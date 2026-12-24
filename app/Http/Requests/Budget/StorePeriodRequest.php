<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePeriodRequest extends FormRequest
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
            'salary' => ['required', 'integer', 'min:1', 'max:'.SalarySplitCalculator::MAX_SALARY],
            'opening_balance' => ['required', 'integer', 'min:-'.SalarySplitCalculator::MAX_SALARY, 'max:'.SalarySplitCalculator::MAX_SALARY],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array{salary: int, opening_balance: int, start_date: string|null}
     */
    public function payload(): array
    {
        return [
            'salary' => $this->integer('salary'),
            'opening_balance' => $this->integer('opening_balance'),
            'start_date' => $this->filled('start_date') ? $this->string('start_date')->toString() : null,
        ];
    }
}
