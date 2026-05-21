<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIActionLog extends Model
{
    use HasFactory;

    protected $table = 'ai_action_logs';

    protected $fillable = [
        'tenant_id',
        'action_type',
        'reference_type',
        'reference_id',
        'details',
        'status',
        'result',
        'executed_at',
    ];

    protected $casts = [
        'details' => 'array',
        'result' => 'array',
        'executed_at' => 'datetime',
    ];
}
