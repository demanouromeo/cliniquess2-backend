<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryResource extends JsonResource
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
            'admission_id' => $this->admission_id,
            'delivery_date' => $this->delivery_date,
            'mode' => $this->mode,
            'outcome' => $this->outcome,
            'complications' => $this->complications,
            'attended_by' => new UserResource($this->whenLoaded('attendedBy')),
            'notes' => $this->notes,
            'newborns' => NewbornResource::collection($this->whenLoaded('newborns')),
            'created_at' => $this->created_at,
        ];
    }
}
