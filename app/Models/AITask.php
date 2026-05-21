<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AITask extends Model
{
    use HasFactory;

    protected $table = 'ai_tasks';

    protected $fillable = [
        'tenant_id',
        'task_name',
        'status',
        'payload',
        'performed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'performed_at' => 'datetime',
    ];
}
