<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentRequest extends FormRequest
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
            'patient_id' => ['sometimes', 'required', 'exists:patients,id'],
            'doctor_id' => ['sometimes', 'required', 'exists:users,id'],
            'scheduled_at' => ['sometimes', 'required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:scheduled,confirmed,completed,cancelled,no_show'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
