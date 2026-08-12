<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ward' => new WardResource($this->whenLoaded('ward')),
            'ward_id' => $this->ward_id,
            'code' => $this->code,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
