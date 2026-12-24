<?php

declare(strict_types=1);

namespace App\Http\Requests\Budget;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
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
            'template_id' => [
                'required',
                'integer',
                Rule::exists('allocation_templates', 'id')->where('user_id', $this->user()->id),
            ],
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array{template_id: int, name: string}
     */
    public function payload(): array
    {
        return [
            'template_id' => $this->integer('template_id'),
            'name' => $this->string('name')->toString(),
        ];
    }
}
