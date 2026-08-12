<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient' => new PatientResource($this->whenLoaded('patient')),
            'patient_id' => $this->patient_id,
            'doctor' => new UserResource($this->whenLoaded('doctor')),
            'doctor_id' => $this->doctor_id,
            'appointment_id' => $this->appointment_id,
            'visit_date' => $this->visit_date,
            'chief_complaint' => $this->chief_complaint,
            'temperature_c' => $this->temperature_c,
            'blood_pressure' => $this->blood_pressure,
            'pulse_bpm' => $this->pulse_bpm,
            'weight_kg' => $this->weight_kg,
            'height_cm' => $this->height_cm,
            'notes' => $this->notes,
            'diagnosis' => $this->diagnosis,
            'prescription' => $this->prescription,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
