<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryRequest extends FormRequest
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
            'admission_id' => ['nullable', 'exists:admissions,id'],
            'delivery_date' => ['nullable', 'date'],
            'mode' => ['required', 'in:vaginal,c_section,assisted'],
            'outcome' => ['required', 'in:live_birth,stillbirth,miscarriage'],
            'complications' => ['nullable', 'string'],
            'attended_by' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'newborns' => ['nullable', 'array'],
            'newborns.*.first_name' => ['nullable', 'string', 'max:255'],
            'newborns.*.sex' => ['required_with:newborns', 'in:male,female'],
            'newborns.*.birth_weight_grams' => ['nullable', 'integer', 'min:0'],
            'newborns.*.apgar_score_1min' => ['nullable', 'integer', 'between:0,10'],
            'newborns.*.apgar_score_5min' => ['nullable', 'integer', 'between:0,10'],
            'newborns.*.status' => ['nullable', 'in:alive,deceased'],
        ];
    }
}
