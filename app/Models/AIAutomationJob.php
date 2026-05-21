<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIAutomationJob extends Model
{
    protected $table = 'ai_automation_jobs';
    protected $fillable = ['type', 'name', 'config', 'status', 'last_run_at'];
    protected $casts = [
        'config' => 'json',
        'last_run_at' => 'datetime',
    ];
}
