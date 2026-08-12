<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewbornResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'delivery_id' => $this->delivery_id,
            'first_name' => $this->first_name,
            'sex' => $this->sex,
            'birth_weight_grams' => $this->birth_weight_grams,
            'apgar_score_1min' => $this->apgar_score_1min,
            'apgar_score_5min' => $this->apgar_score_5min,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
