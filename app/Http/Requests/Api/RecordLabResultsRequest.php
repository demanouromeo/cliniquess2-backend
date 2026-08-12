<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecordLabResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'exists:lab_order_items,id'],
            'items.*.result_value' => ['required', 'string', 'max:255'],
            'items.*.result_flag' => ['nullable', 'in:normal,abnormal'],
            'items.*.result_notes' => ['nullable', 'string'],
        ];
    }
}
