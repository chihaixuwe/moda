<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIDecision extends Model
{
    use HasFactory;

    protected $table = 'ai_decisions';

    protected $fillable = [
        'tenant_id',
        'ai_role',
        'decision_type',
        'payload',
        'status',
        'approved',
        'approved_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'approved' => 'boolean',
        'approved_at' => 'datetime',
    ];
}
