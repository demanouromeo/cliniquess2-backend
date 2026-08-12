<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ImagingOrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'imaging_order_id' => $this->imaging_order_id,
            'imaging_exam' => new ImagingExamResource($this->whenLoaded('imagingExam')),
            'imaging_exam_id' => $this->imaging_exam_id,
            'report_text' => $this->report_text,
            'attachment_url' => $this->attachment_path ? Storage::disk('public')->url($this->attachment_path) : null,
            'resulted_at' => $this->resulted_at,
            'resulted_by' => new UserResource($this->whenLoaded('resultedBy')),
        ];
    }
}
