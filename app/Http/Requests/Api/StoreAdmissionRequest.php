<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAdmissionRequest extends FormRequest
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
            'patient_id' => ['required', 'exists:patients,id'],
            'bed_id' => ['required', 'exists:beds,id'],
            'admitting_doctor_id' => ['nullable', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'string'],
            'admitted_at' => ['nullable', 'date'],
        ];
    }
}
