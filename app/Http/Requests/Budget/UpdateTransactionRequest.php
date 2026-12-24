<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $transaction = $this->route('transaction');
        $isAdjustment = $transaction instanceof Transaction
            && $transaction->type === TransactionType::Adjustment;

        return [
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
     *     amount: int,
     *     allocation_id?: int|null,
     *     category_id?: int|null,
     *     payment_method?: PaymentMethod|null,
     *     occurred_on?: string|null,
     *     note?: string|null,
     * }
     */
    public function payload(): array
    {
        $payload = [
            'amount' => $this->integer('amount'),
        ];

        if ($this->has('allocation_id')) {
            $payload['allocation_id'] = $this->filled('allocation_id') ? $this->integer('allocation_id') : null;
        }

        if ($this->has('category_id')) {
            $payload['category_id'] = $this->filled('category_id') ? $this->integer('category_id') : null;
        }

        if ($this->has('payment_method')) {
            $payload['payment_method'] = $this->filled('payment_method') ? $this->enum('payment_method', PaymentMethod::class) : null;
        }

        if ($this->has('occurred_on')) {
            $payload['occurred_on'] = $this->filled('occurred_on') ? $this->string('occurred_on')->toString() : null;
        }

        if ($this->has('note')) {
            $payload['note'] = $this->filled('note') ? $this->string('note')->toString() : null;
        }

        return $payload;
    }
}
