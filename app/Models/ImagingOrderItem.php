<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagingOrderItem extends Model
{
    /** @use HasFactory<\Database\Factories\ImagingOrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'imaging_order_id',
        'imaging_exam_id',
        'report_text',
        'attachment_path',
        'resulted_at',
        'resulted_by',
    ];

    protected $casts = [
        'resulted_at' => 'datetime',
    ];

    public function imagingOrder(): BelongsTo
    {
        return $this->belongsTo(ImagingOrder::class);
    }

    public function imagingExam(): BelongsTo
    {
        return $this->belongsTo(ImagingExam::class);
    }

    public function resultedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resulted_by');
    }
}
