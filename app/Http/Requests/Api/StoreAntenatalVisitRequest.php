<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAntenatalVisitRequest extends FormRequest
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
            'visit_date' => ['nullable', 'date'],
            'gestational_age_weeks' => ['nullable', 'integer', 'min:0'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'blood_pressure' => ['nullable', 'string', 'max:50'],
            'fundal_height_cm' => ['nullable', 'numeric', 'min:0'],
            'fetal_heartbeat' => ['nullable', 'in:present,absent,not_checked'],
            'next_visit_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
