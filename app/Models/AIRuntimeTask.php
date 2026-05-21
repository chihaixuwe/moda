<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIRuntimeTask extends Model
{
    protected $table = 'ai_runtime_tasks';
    protected $fillable = ['action', 'module', 'provider_id', 'payload', 'result', 'status', 'duration'];
    protected $casts = [
        'payload' => 'json',
        'result' => 'json',
    ];
}
