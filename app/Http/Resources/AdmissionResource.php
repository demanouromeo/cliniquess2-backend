<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdmissionResource extends JsonResource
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
            'bed' => new BedResource($this->whenLoaded('bed')),
            'bed_id' => $this->bed_id,
            'admitting_doctor' => new UserResource($this->whenLoaded('admittingDoctor')),
            'admitting_doctor_id' => $this->admitting_doctor_id,
            'reason' => $this->reason,
            'diagnosis' => $this->diagnosis,
            'status' => $this->status,
            'admitted_at' => $this->admitted_at,
            'discharged_at' => $this->discharged_at,
            'discharge_summary' => $this->discharge_summary,
            'notes' => AdmissionNoteResource::collection($this->whenLoaded('notes')),
            'created_at' => $this->created_at,
        ];
    }
}
