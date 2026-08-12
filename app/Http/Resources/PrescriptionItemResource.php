<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prescription_id' => $this->prescription_id,
            'medication' => new MedicationResource($this->whenLoaded('medication')),
            'medication_id' => $this->medication_id,
            'dosage' => $this->dosage,
            'quantity_prescribed' => $this->quantity_prescribed,
            'quantity_dispensed' => $this->quantity_dispensed,
            'quantity_remaining' => $this->quantityRemaining(),
        ];
    }
}
