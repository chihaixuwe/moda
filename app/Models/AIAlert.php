<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIAlert extends Model
{
    use HasFactory;

    protected $table = 'ai_alerts';

    protected $fillable = [
        'tenant_id',
        'title',
        'message',
        'severity',
        'meta',
        'read',
    ];

    protected $casts = [
        'meta' => 'array',
        'read' => 'boolean',
    ];
}
