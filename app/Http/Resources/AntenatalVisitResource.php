<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AntenatalVisitResource extends JsonResource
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
            'visit_date' => $this->visit_date,
            'gestational_age_weeks' => $this->gestational_age_weeks,
            'weight_kg' => $this->weight_kg,
            'blood_pressure' => $this->blood_pressure,
            'fundal_height_cm' => $this->fundal_height_cm,
            'fetal_heartbeat' => $this->fetal_heartbeat,
            'next_visit_date' => $this->next_visit_date,
            'notes' => $this->notes,
            'recorded_by' => new UserResource($this->whenLoaded('recordedBy')),
            'created_at' => $this->created_at,
        ];
    }
}
