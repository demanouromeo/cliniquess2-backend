<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImagingExam extends Model
{
    /** @use HasFactory<\Database\Factories\ImagingExamFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'modality',
        'price',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'integer',
    ];
}
