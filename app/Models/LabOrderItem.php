<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabOrderItem extends Model
{
    /** @use HasFactory<\Database\Factories\LabOrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'lab_order_id',
        'lab_test_id',
        'result_value',
        'result_flag',
        'result_notes',
        'resulted_at',
        'resulted_by',
    ];

    protected $casts = [
        'resulted_at' => 'datetime',
    ];

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    public function resultedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resulted_by');
    }
}
