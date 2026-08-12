<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabOrderResource extends JsonResource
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
            'consultation_id' => $this->consultation_id,
            'ordered_by' => new UserResource($this->whenLoaded('orderedBy')),
            'status' => $this->status,
            'ordered_at' => $this->ordered_at,
            'collected_at' => $this->collected_at,
            'items' => LabOrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
        ];
    }
}
