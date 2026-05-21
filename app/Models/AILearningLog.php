<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AILearningLog extends Model
{
    use HasFactory;

    protected $table = 'ai_learning_logs';

    protected $fillable = [
        'tenant_id',
        'ai_role',
        'event_type',
        'context',
        'result',
        'approved',
        'success',
    ];

    protected $casts = [
        'context' => 'array',
        'result' => 'array',
        'approved' => 'boolean',
        'success' => 'boolean',
    ];
}
