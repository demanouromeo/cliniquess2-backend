<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabTestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'sample_type' => $this->sample_type,
            'unit' => $this->unit,
            'reference_range' => $this->reference_range,
            'price' => $this->price,
            'is_active' => $this->is_active,
        ];
    }
}
