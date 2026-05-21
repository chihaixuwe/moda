<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIMemory extends Model
{
    use HasFactory;

    protected $table = 'ai_memories';

    protected $fillable = [
        'tenant_id',
        'department',
        'category',
        'memory_key',
        'value',
        'summary',
        'source',
    ];

    protected $casts = [
        'value' => 'array',
    ];
}
