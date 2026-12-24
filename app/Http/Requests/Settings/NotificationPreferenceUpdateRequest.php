<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotificationPreferenceUpdateRequest extends FormRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('payday_day') === '') {
            $this->merge(['payday_day' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'weekly_balance_check_enabled' => ['required', 'boolean'],
            'weekly_balance_check_day' => ['required', 'integer', 'between:0,6'],
            'weekly_balance_check_hour' => ['required', 'integer', 'between:0,23'],
            'unpaid_bills_enabled' => ['required', 'boolean'],
            'budget_threshold_enabled' => ['required', 'boolean'],
            'period_summary_enabled' => ['required', 'boolean'],
            'payday_reminder_enabled' => ['required', 'boolean'],
            'payday_day' => ['nullable', 'integer', 'between:1,31'],
            'include_amounts_in_email' => ['required', 'boolean'],
        ];
    }
}
