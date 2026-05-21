<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIPrediction extends Model
{
    use HasFactory;

    protected $table = 'ai_predictions';

    protected $fillable = [
        'tenant_id',
        'category',
        'title',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
