<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use App\Enums\PaymentMethod;
use App\Models\Allocation;
use App\Support\Budget\SalarySplitCalculator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        $allocation = $this->route('allocation');

        return $allocation instanceof Allocation
            && ($this->user()?->can('payBill', $allocation) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'integer', 'min:1', 'max:'.SalarySplitCalculator::MAX_SALARY],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'occurred_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array{
     *     amount: int|null,
     *     payment_method: PaymentMethod|null,
     *     occurred_on: string|null,
     *     note: string|null,
     * }
     */
    public function payload(): array
    {
        return [
            'amount' => $this->filled('amount') ? $this->integer('amount') : null,
            'payment_method' => $this->filled('payment_method') ? $this->enum('payment_method', PaymentMethod::class) : null,
            'occurred_on' => $this->filled('occurred_on') ? $this->string('occurred_on')->toString() : null,
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }
}
