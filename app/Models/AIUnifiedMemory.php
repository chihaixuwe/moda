<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIUnifiedMemory extends Model
{
    protected $table = 'ai_unified_memory';
    protected $fillable = ['category', 'memory_key', 'value', 'summary'];
    protected $casts = [
        'value' => 'json',
    ];
}
