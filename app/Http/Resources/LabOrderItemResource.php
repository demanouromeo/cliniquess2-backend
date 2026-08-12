<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabOrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lab_order_id' => $this->lab_order_id,
            'lab_test' => new LabTestResource($this->whenLoaded('labTest')),
            'lab_test_id' => $this->lab_test_id,
            'result_value' => $this->result_value,
            'result_flag' => $this->result_flag,
            'result_notes' => $this->result_notes,
            'resulted_at' => $this->resulted_at,
            'resulted_by' => new UserResource($this->whenLoaded('resultedBy')),
        ];
    }
}
