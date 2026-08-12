<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBedRequest extends FormRequest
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
            'ward_id' => ['required', 'exists:wards,id'],
            'code' => ['required', 'string', 'max:50'],
            'status' => ['nullable', 'in:available,occupied,maintenance,out_of_service'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
