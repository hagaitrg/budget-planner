<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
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
        $isAdjustment = $this->input('type') === TransactionType::Adjustment->value;

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => $isAdjustment
                ? ['required', 'integer', 'not_in:0', 'min:-'.SalarySplitCalculator::MAX_SALARY, 'max:'.SalarySplitCalculator::MAX_SALARY]
                : ['required', 'integer', 'min:1', 'max:'.SalarySplitCalculator::MAX_SALARY],
            'allocation_id' => [
                'nullable',
                'integer',
                Rule::exists('allocations', 'id')->where('user_id', $this->user()->id),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'payment_method' => $isAdjustment
                ? ['nullable', Rule::enum(PaymentMethod::class)]
                : ['required', Rule::enum(PaymentMethod::class)],
            'occurred_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array{
     *     type: TransactionType,
     *     amount: int,
     *     allocation_id: int|null,
     *     category_id: int|null,
     *     payment_method: PaymentMethod|null,
     *     occurred_on: string|null,
     *     note: string|null,
     * }
     */
    public function payload(): array
    {
        return [
            'type' => $this->enum('type', TransactionType::class) ?? TransactionType::Expense,
            'amount' => $this->integer('amount'),
            'allocation_id' => $this->filled('allocation_id') ? $this->integer('allocation_id') : null,
            'category_id' => $this->filled('category_id') ? $this->integer('category_id') : null,
            'payment_method' => $this->filled('payment_method') ? $this->enum('payment_method', PaymentMethod::class) : null,
            'occurred_on' => $this->filled('occurred_on') ? $this->string('occurred_on')->toString() : null,
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }
}
